<?php

namespace app\admin\controller;

use app\api\model\User;
use app\api\model\UserComputingOrder;
use app\api\model\DailyEarning;
use app\api\model\ReferralEarning;
use app\api\model\WithdrawalRequest;
use app\api\model\ComputingProduct;
use app\api\service\EarningService;
use think\facade\Request;

class Dashboard extends BaseController
{
    public function index()
    {
        $statistics = EarningService::getPlatformStatistics();

        $todayStats = $this->getTodayStatistics();

        $recentUsers = User::order('created_at desc')->limit(10)->select();
        $recentOrders = UserComputingOrder::with('user')->order('created_at desc')->limit(10)->select();
        $pendingWithdrawals = WithdrawalRequest::where('status', 0)->count();

        $data = [
            'statistics' => $statistics,
            'today_stats' => $todayStats,
            'recent_users' => $recentUsers,
            'recent_orders' => $recentOrders,
            'pending_withdrawals' => $pendingWithdrawals
        ];

        return $this->success('获取成功', $data);
    }

    public function statistics()
    {
        $startDate = Request::param('start_date', date('Y-m-01'));
        $endDate = Request::param('end_date', date('Y-m-d'));

        $statistics = EarningService::getPlatformStatistics($startDate, $endDate);

        $chartData = $this->getChartData($startDate, $endDate);

        return $this->success('获取成功', [
            'statistics' => $statistics,
            'charts' => $chartData
        ]);
    }

    public function userGrowth()
    {
        $days = Request::param('days', 30);
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        $endDate = date('Y-m-d');

        $growth = [];
        for ($i = $days; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $count = User::where('created_at', 'like', $date . '%')->count();
            $growth[] = [
                'date' => $date,
                'count' => $count
            ];
        }

        return $this->success('获取成功', $growth);
    }

    public function orderTrends()
    {
        $days = Request::param('days', 30);
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        $endDate = date('Y-m-d');

        $trends = [];
        for ($i = $days; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $count = UserComputingOrder::where('pay_status', 1)
                                      ->where('created_at', 'like', $date . '%')
                                      ->count();
            $amount = UserComputingOrder::where('pay_status', 1)
                                       ->where('created_at', 'like', $date . '%')
                                       ->sum('total_amount');
            $trends[] = [
                'date' => $date,
                'count' => $count,
                'amount' => $amount
            ];
        }

        return $this->success('获取成功', $trends);
    }

    public function productStats()
    {
        $products = ComputingProduct::where('status', 1)->select();

        $stats = [];
        foreach ($products as $product) {
            $stats[] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'sales_count' => $product->getSalesCount(),
                'sales_amount' => $product->getSalesAmount(),
                'daily_return_rate' => $product->daily_return_rate * 100 . '%'
            ];
        }

        return $this->success('获取成功', $stats);
    }

    private function getTodayStatistics()
    {
        $today = date('Y-m-d');

        return [
            'new_users' => User::where('created_at', 'like', $today . '%')->count(),
            'new_orders' => UserComputingOrder::where('pay_status', 1)
                                             ->where('created_at', 'like', $today . '%')
                                             ->count(),
            'today_sales' => UserComputingOrder::where('pay_status', 1)
                                              ->where('created_at', 'like', $today . '%')
                                              ->sum('total_amount'),
            'today_earnings' => DailyEarning::where('earning_date', $today)
                                           ->where('status', 1)
                                           ->sum('earning_amount'),
            'today_withdrawals' => WithdrawalRequest::where('created_at', 'like', $today . '%')
                                                  ->sum('amount'),
            'pending_withdrawals' => WithdrawalRequest::where('status', 0)->count()
        ];
    }

    private function getChartData($startDate, $endDate)
    {
        $userGrowth = [];
        $orderTrends = [];
        $earningTrends = [];

        $period = new \DatePeriod(
            new \DateTime($startDate),
            new \DateInterval('P1D'),
            new \DateTime($endDate . ' +1 day')
        );

        foreach ($period as $date) {
            $dateStr = $date->format('Y-m-d');

            $userGrowth[] = [
                'date' => $dateStr,
                'count' => User::where('created_at', 'like', $dateStr . '%')->count()
            ];

            $orderTrends[] = [
                'date' => $dateStr,
                'count' => UserComputingOrder::where('pay_status', 1)
                                            ->where('created_at', 'like', $dateStr . '%')
                                            ->count(),
                'amount' => UserComputingOrder::where('pay_status', 1)
                                             ->where('created_at', 'like', $dateStr . '%')
                                             ->sum('total_amount')
            ];

            $earningTrends[] = [
                'date' => $dateStr,
                'amount' => DailyEarning::where('earning_date', $dateStr)
                                       ->where('status', 1)
                                       ->sum('earning_amount')
            ];
        }

        return [
            'user_growth' => $userGrowth,
            'order_trends' => $orderTrends,
            'earning_trends' => $earningTrends
        ];
    }
}