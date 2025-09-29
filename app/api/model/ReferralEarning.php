<?php

namespace app\api\model;

use think\Model;

class ReferralEarning extends Model
{
    protected $table = 'referral_earnings';
    protected $pk = 'id';

    protected $type = [
        'level' => 'integer',
        'commission_rate' => 'float',
        'base_amount' => 'float',
        'commission_amount' => 'float',
        'status' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] ? '已发放' : '未发放';
    }

    public function getLevelTextAttr($value, $data)
    {
        $levels = [1 => '一级', 2 => '二级', 3 => '三级', 4 => '四级', 5 => '五级'];
        return $levels[$data['level']] ?? '未知';
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referee()
    {
        return $this->belongsTo(User::class, 'referee_id');
    }

    public function order()
    {
        return $this->belongsTo(UserComputingOrder::class, 'order_id');
    }

    public static function createReferralEarning($referrerId, $refereeId, $orderId, $level, $commissionRate, $baseAmount)
    {
        $commissionAmount = $baseAmount * $commissionRate / 100;

        $earning = new self();
        $earning->referrer_id = $referrerId;
        $earning->referee_id = $refereeId;
        $earning->order_id = $orderId;
        $earning->level = $level;
        $earning->commission_rate = $commissionRate;
        $earning->base_amount = $baseAmount;
        $earning->commission_amount = $commissionAmount;
        $earning->status = 0;

        return $earning->save();
    }

    public function distribute()
    {
        if ($this->status == 1) {
            return false;
        }

        $referrer = $this->referrer;
        if (!$referrer) {
            return false;
        }

        $referrer->updateBalance($this->commission_amount, 'available');
        $referrer->total_earnings += $this->commission_amount;
        $referrer->save();

        $this->status = 1;
        $this->save();

        FundFlow::createFlow(
            $referrer->id,
            'commission',
            $this->commission_amount,
            "第{$this->level}级推广奖励",
            'ORDER_' . $this->order_id
        );

        return true;
    }

    public static function processOrderCommission($orderId)
    {
        $order = UserComputingOrder::find($orderId);
        if (!$order || $order->pay_status != 1) {
            return false;
        }

        $user = $order->user;
        if (!$user || !$user->parent_id) {
            return true;
        }

        $commissionRates = [
            1 => 70,  // 一级代理 70%
            2 => 2,   // 二级代理 2%
            3 => 1,   // 三级代理 1%
            4 => 1,   // 四级代理 1%
            5 => 1    // 五级代理 1%
        ];

        $currentUser = $user;
        $level = 1;

        while ($currentUser->parent_id && $level <= 5) {
            $parent = User::find($currentUser->parent_id);
            if (!$parent || $parent->status != 1) {
                break;
            }

            if (isset($commissionRates[$level])) {
                $commissionRate = $commissionRates[$level];

                $exists = self::where('referrer_id', $parent->id)
                             ->where('referee_id', $user->id)
                             ->where('order_id', $orderId)
                             ->where('level', $level)
                             ->find();

                if (!$exists) {
                    self::createReferralEarning(
                        $parent->id,
                        $user->id,
                        $orderId,
                        $level,
                        $commissionRate,
                        $order->total_amount
                    );
                }
            }

            $currentUser = $parent;
            $level++;
        }

        return true;
    }

    public static function batchDistribute()
    {
        $earnings = self::where('status', 0)->select();

        $successCount = 0;
        foreach ($earnings as $earning) {
            if ($earning->distribute()) {
                $successCount++;
            }
        }

        return $successCount;
    }
}