<?php

namespace app\api\model;

use think\Model;

class WithdrawalRequest extends Model
{
    protected $table = 'withdrawal_requests';
    protected $pk = 'id';

    protected $type = [
        'amount' => 'float',
        'fee' => 'float',
        'actual_amount' => 'float',
        'status' => 'integer',
        'processed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function getStatusTextAttr($value, $data)
    {
        $status = [0 => '待审核', 1 => '审核通过', 2 => '审核拒绝', 3 => '已转账'];
        return $status[$data['status']] ?? '未知';
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function createRequest($userId, $amount, $bankInfo)
    {
        $user = User::find($userId);
        if (!$user) {
            return ['code' => 0, 'msg' => '用户不存在'];
        }

        $minAmount = config('system.min_withdrawal_amount', 100);
        $maxAmount = config('system.max_withdrawal_amount', 50000);

        if ($amount < $minAmount) {
            return ['code' => 0, 'msg' => "最小提现金额为{$minAmount}元"];
        }

        if ($amount > $maxAmount) {
            return ['code' => 0, 'msg' => "最大提现金额为{$maxAmount}元"];
        }

        if ($user->available_balance < $amount) {
            return ['code' => 0, 'msg' => '可用余额不足'];
        }

        $feeRate = config('system.withdrawal_fee_rate', 0.01);
        $fee = $amount * $feeRate;
        $actualAmount = $amount - $fee;

        if ($user->available_balance < $amount) {
            return ['code' => 0, 'msg' => '可用余额不足（含手续费）'];
        }

        $pendingCount = self::where('user_id', $userId)
                           ->where('status', 0)
                           ->count();

        if ($pendingCount > 0) {
            return ['code' => 0, 'msg' => '您有待处理的提现申请，请等待处理'];
        }

        $todayCount = self::where('user_id', $userId)
                         ->where('created_at', '>=', date('Y-m-d'))
                         ->count();

        if ($todayCount >= 3) {
            return ['code' => 0, 'msg' => '每日最多可申请3次提现'];
        }

        $user->available_balance -= $amount;
        $user->frozen_balance += $amount;
        $user->save();

        $request = new self();
        $request->user_id = $userId;
        $request->amount = $amount;
        $request->fee = $fee;
        $request->actual_amount = $actualAmount;
        $request->bank_name = $bankInfo['bank_name'] ?? '';
        $request->bank_account = $bankInfo['bank_account'] ?? '';
        $request->account_holder = $bankInfo['account_holder'] ?? '';
        $request->status = 0;

        if ($request->save()) {
            FundFlow::createFlow($userId, 'withdraw', -$amount, '提现申请', 'WD_' . $request->id);
            return ['code' => 1, 'msg' => '提现申请提交成功', 'data' => $request];
        }

        $user->available_balance += $amount;
        $user->frozen_balance -= $amount;
        $user->save();

        return ['code' => 0, 'msg' => '提现申请失败，请重试'];
    }

    public function approve($adminRemark = '')
    {
        if ($this->status != 0) {
            return ['code' => 0, 'msg' => '该申请已处理'];
        }

        $user = $this->user;
        if (!$user) {
            return ['code' => 0, 'msg' => '用户不存在'];
        }

        $user->frozen_balance -= $this->amount;
        $user->save();

        $this->status = 1;
        $this->admin_remark = $adminRemark;
        $this->processed_at = date('Y-m-d H:i:s');
        $this->save();

        return ['code' => 1, 'msg' => '审核通过'];
    }

    public function reject($adminRemark = '')
    {
        if ($this->status != 0) {
            return ['code' => 0, 'msg' => '该申请已处理'];
        }

        $user = $this->user;
        if (!$user) {
            return ['code' => 0, 'msg' => '用户不存在'];
        }

        $user->available_balance += $this->amount;
        $user->frozen_balance -= $this->amount;
        $user->save();

        $this->status = 2;
        $this->admin_remark = $adminRemark;
        $this->processed_at = date('Y-m-d H:i:s');
        $this->save();

        return ['code' => 1, 'msg' => '审核拒绝'];
    }

    public function complete($adminRemark = '')
    {
        if ($this->status != 1) {
            return ['code' => 0, 'msg' => '该申请状态不正确'];
        }

        $this->status = 3;
        $this->admin_remark = $adminRemark;
        $this->processed_at = date('Y-m-d H:i:s');
        $this->save();

        return ['code' => 1, 'msg' => '转账完成'];
    }

    public static function getStatistics($startDate = null, $endDate = null)
    {
        if (!$startDate) {
            $startDate = date('Y-m-d', strtotime('-30 days'));
        }
        if (!$endDate) {
            $endDate = date('Y-m-d');
        }

        $query = self::where('created_at', 'between', [$startDate, $endDate]);

        return [
            'total_count' => $query->count(),
            'total_amount' => $query->sum('amount'),
            'pending_count' => $query->where('status', 0)->count(),
            'approved_count' => $query->where('status', 1)->count(),
            'rejected_count' => $query->where('status', 2)->count(),
            'completed_count' => $query->where('status', 3)->count(),
            'completed_amount' => $query->where('status', 3)->sum('actual_amount'),
        ];
    }
}