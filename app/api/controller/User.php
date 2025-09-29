<?php

namespace app\api\controller;

use app\api\model\User as UserModel;
use app\api\model\FundFlow;
use app\api\model\UserComputingOrder;
use app\api\model\DailyEarning;
use app\api\model\ReferralEarning;
use app\api\model\WithdrawalRequest;
use think\facade\Request;

class User extends BaseController
{
    public function initialize()
    {
        parent::initialize();
        $check = $this->requireAuth();
        if ($check) return $check;
    }

    public function dashboard()
    {
        $user = $this->getUser();

        $todayEarnings = DailyEarning::where('user_id', $user->id)
                                   ->where('earning_date', date('Y-m-d'))
                                   ->where('status', 1)
                                   ->sum('earning_amount');

        $totalEarnings = DailyEarning::where('user_id', $user->id)
                                   ->where('status', 1)
                                   ->sum('earning_amount');

        $activeOrders = UserComputingOrder::where('user_id', $user->id)
                                         ->where('status', 1)
                                         ->where('pay_status', 1)
                                         ->count();

        $totalOrders = UserComputingOrder::where('user_id', $user->id)
                                        ->where('pay_status', 1)
                                        ->sum('total_amount');

        $todayCommissions = ReferralEarning::where('referrer_id', $user->id)
                                          ->where('status', 1)
                                          ->whereTime('created_at', 'today')
                                          ->sum('commission_amount');

        $totalCommissions = ReferralEarning::where('referrer_id', $user->id)
                                          ->where('status', 1)
                                          ->sum('commission_amount');

        $teamCount = $user->getTeamCount();
        $teamOrders = $user->getTotalTeamOrders();

        $data = [
            'user_info' => $user->hidden(['password'])->toArray(),
            'balance' => [
                'available' => $user->available_balance,
                'frozen' => $user->frozen_balance,
                'total' => $user->available_balance + $user->frozen_balance
            ],
            'earnings' => [
                'today' => $todayEarnings,
                'total' => $totalEarnings
            ],
            'orders' => [
                'active' => $activeOrders,
                'total_amount' => $totalOrders
            ],
            'commissions' => [
                'today' => $todayCommissions,
                'total' => $totalCommissions
            ],
            'team' => [
                'count' => $teamCount,
                'orders' => $teamOrders
            ]
        ];

        return $this->success('获取成功', $data);
    }

    public function balance()
    {
        $user = $this->getUser();

        $page = Request::param('page', 1);
        $limit = Request::param('limit', 20);
        $type = Request::param('type', '');

        $flows = FundFlow::getUserFlows($user->id, $type, $limit, $page);

        $data = [
            'available_balance' => $user->available_balance,
            'frozen_balance' => $user->frozen_balance,
            'total_balance' => $user->available_balance + $user->frozen_balance,
            'flows' => $this->paginate($flows->items(), $flows->total(), $page, $limit)
        ];

        return $this->success('获取成功', $data);
    }

    public function earnings()
    {
        $user = $this->getUser();
        $page = Request::param('page', 1);
        $limit = Request::param('limit', 20);

        $query = DailyEarning::where('user_id', $user->id)->order('earning_date desc');
        $total = $query->count();
        $earnings = $query->page($page, $limit)->select();

        $totalAmount = DailyEarning::where('user_id', $user->id)
                                 ->where('status', 1)
                                 ->sum('earning_amount');

        $todayAmount = DailyEarning::where('user_id', $user->id)
                                 ->where('earning_date', date('Y-m-d'))
                                 ->where('status', 1)
                                 ->sum('earning_amount');

        $data = [
            'statistics' => [
                'total_amount' => $totalAmount,
                'today_amount' => $todayAmount
            ],
            'list' => $this->paginate($earnings, $total, $page, $limit)
        ];

        return $this->success('获取成功', $data);
    }

    public function commissions()
    {
        $user = $this->getUser();
        $page = Request::param('page', 1);
        $limit = Request::param('limit', 20);

        $query = ReferralEarning::where('referrer_id', $user->id)->order('created_at desc');
        $total = $query->count();
        $commissions = $query->page($page, $limit)->with(['referee', 'order'])->select();

        $totalAmount = ReferralEarning::where('referrer_id', $user->id)
                                    ->where('status', 1)
                                    ->sum('commission_amount');

        $todayAmount = ReferralEarning::where('referrer_id', $user->id)
                                    ->where('status', 1)
                                    ->whereTime('created_at', 'today')
                                    ->sum('commission_amount');

        $data = [
            'statistics' => [
                'total_amount' => $totalAmount,
                'today_amount' => $todayAmount
            ],
            'list' => $this->paginate($commissions, $total, $page, $limit)
        ];

        return $this->success('获取成功', $data);
    }

    public function team()
    {
        $user = $this->getUser();
        $page = Request::param('page', 1);
        $limit = Request::param('limit', 20);

        $query = UserModel::where('parent_id', $user->id)->order('created_at desc');
        $total = $query->count();
        $team = $query->page($page, $limit)->select();

        foreach ($team as &$member) {
            $member = $member->hidden(['password'])->toArray();
            $member['order_count'] = UserComputingOrder::where('user_id', $member['id'])->where('pay_status', 1)->count();
            $member['order_amount'] = UserComputingOrder::where('user_id', $member['id'])->where('pay_status', 1)->sum('total_amount');
            $member['earnings'] = DailyEarning::where('user_id', $member['id'])->where('status', 1)->sum('earning_amount');
        }

        $teamStatistics = [
            'total_members' => $user->getTeamCount(),
            'direct_members' => $total,
            'total_orders' => $user->getTotalTeamOrders(),
            'total_commissions' => ReferralEarning::where('referrer_id', $user->id)->where('status', 1)->sum('commission_amount')
        ];

        $data = [
            'statistics' => $teamStatistics,
            'list' => $this->paginate($team, $total, $page, $limit)
        ];

        return $this->success('获取成功', $data);
    }

    public function withdraw()
    {
        $user = $this->getUser();
        $amount = Request::param('amount', 0);
        $bankInfo = Request::param('bank_info', []);

        if (!$user->is_verified) {
            return $this->error('请先完成实名认证');
        }

        $result = WithdrawalRequest::createRequest($user->id, $amount, $bankInfo);

        if ($result['code'] == 1) {
            return $this->success($result['msg'], $result['data'] ?? []);
        } else {
            return $this->error($result['msg']);
        }
    }

    public function withdrawals()
    {
        $user = $this->getUser();
        $page = Request::param('page', 1);
        $limit = Request::param('limit', 20);

        $query = WithdrawalRequest::where('user_id', $user->id)->order('created_at desc');
        $total = $query->count();
        $withdrawals = $query->page($page, $limit)->select();

        $statistics = [
            'total_amount' => WithdrawalRequest::where('user_id', $user->id)->sum('amount'),
            'completed_amount' => WithdrawalRequest::where('user_id', $user->id)->where('status', 3)->sum('actual_amount'),
            'pending_amount' => WithdrawalRequest::where('user_id', $user->id)->where('status', 0)->sum('amount')
        ];

        $data = [
            'statistics' => $statistics,
            'list' => $this->paginate($withdrawals, $total, $page, $limit)
        ];

        return $this->success('获取成功', $data);
    }
}