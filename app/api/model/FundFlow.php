<?php

namespace app\api\model;

use think\Model;

class FundFlow extends Model
{
    protected $table = 'fund_flows';
    protected $pk = 'id';

    protected $type = [
        'amount' => 'float',
        'balance_before' => 'float',
        'balance_after' => 'float',
        'status' => 'boolean',
        'created_at' => 'datetime'
    ];

    public function getTypeTextAttr($value, $data)
    {
        $types = [
            'recharge' => '充值',
            'withdraw' => '提现',
            'earning' => '收益',
            'commission' => '推广奖励',
            'purchase' => '购买'
        ];
        return $types[$data['type']] ?? '未知';
    }

    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] ? '成功' : '失败';
    }

    public function getAmountTextAttr($value, $data)
    {
        $prefix = in_array($data['type'], ['withdraw', 'purchase']) ? '-' : '+';
        return $prefix . number_format($data['amount'], 2);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function createFlow($userId, $type, $amount, $description = '', $orderNo = '')
    {
        $user = User::find($userId);
        if (!$user) {
            return false;
        }

        $balanceBefore = $user->available_balance;

        if (in_array($type, ['withdraw', 'purchase'])) {
            $balanceAfter = $balanceBefore - $amount;
        } else {
            $balanceAfter = $balanceBefore + $amount;
        }

        $flow = new self();
        $flow->user_id = $userId;
        $flow->type = $type;
        $flow->amount = abs($amount);
        $flow->balance_before = $balanceBefore;
        $flow->balance_after = $balanceAfter;
        $flow->order_no = $orderNo;
        $flow->description = $description;
        $flow->status = 1;

        return $flow->save();
    }

    public static function getUserFlows($userId, $type = '', $limit = 20, $page = 1)
    {
        $query = self::where('user_id', $userId)
                    ->where('status', 1)
                    ->order('created_at desc');

        if ($type) {
            $query->where('type', $type);
        }

        return $query->paginate([
            'list_rows' => $limit,
            'page' => $page
        ]);
    }

    public static function getUserBalanceHistory($userId, $days = 30)
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));

        return self::where('user_id', $userId)
                  ->where('status', 1)
                  ->where('created_at', '>=', $startDate)
                  ->order('created_at asc')
                  ->column('balance_after,created_at');
    }

    public static function getDailyStatistics($startDate, $endDate)
    {
        return self::where('status', 1)
                  ->where('created_at', 'between', [$startDate, $endDate])
                  ->field('date(created_at) as date, type, sum(amount) as total_amount, count(*) as count')
                  ->group('date(created_at), type')
                  ->select()
                  ->toArray();
    }
}