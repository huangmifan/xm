<?php

namespace app\api\model;

use think\Model;

class DailyEarning extends Model
{
    protected $table = 'daily_earnings';
    protected $pk = 'id';

    protected $type = [
        'computing_power' => 'float',
        'daily_rate' => 'float',
        'earning_amount' => 'float',
        'status' => 'boolean',
        'earning_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] ? '已发放' : '未发放';
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order()
    {
        return $this->belongsTo(UserComputingOrder::class, 'order_id');
    }

    public static function createDailyEarning($userId, $orderId, $earningDate, $computingPower, $dailyRate, $earningAmount)
    {
        $earning = new self();
        $earning->user_id = $userId;
        $earning->order_id = $orderId;
        $earning->earning_date = $earningDate;
        $earning->computing_power = $computingPower;
        $earning->daily_rate = $dailyRate;
        $earning->earning_amount = $earningAmount;
        $earning->status = 0;

        return $earning->save();
    }

    public function distribute()
    {
        if ($this->status == 1) {
            return false;
        }

        $user = $this->user;
        if (!$user) {
            return false;
        }

        $user->updateBalance($this->earning_amount, 'available');
        $this->status = 1;
        $this->save();

        FundFlow::createFlow($user->id, 'earning', $this->earning_amount, '每日收益发放', 'ORDER_' . $this->order_id);

        return true;
    }

    public static function batchDistribute($date = null)
    {
        if (!$date) {
            $date = date('Y-m-d', strtotime('-1 day'));
        }

        $earnings = self::where('earning_date', $date)
                       ->where('status', 0)
                       ->select();

        $successCount = 0;
        foreach ($earnings as $earning) {
            if ($earning->distribute()) {
                $successCount++;
            }
        }

        return $successCount;
    }

    public static function generateTodayEarnings()
    {
        $today = date('Y-m-d');

        $activeOrders = UserComputingOrder::where('status', 1)
                                         ->where('pay_status', 1)
                                         ->where('start_date', '<=', $today)
                                         ->where('end_date', '>=', $today)
                                         ->select();

        $generatedCount = 0;
        foreach ($activeOrders as $order) {
            $exists = self::where('user_id', $order->user_id)
                         ->where('order_id', $order->id)
                         ->where('earning_date', $today)
                         ->find();

            if (!$exists) {
                $earningAmount = $order->total_amount * $order->daily_return_rate;

                if (self::createDailyEarning(
                    $order->user_id,
                    $order->id,
                    $today,
                    $order->computing_power,
                    $order->daily_return_rate,
                    $earningAmount
                )) {
                    $generatedCount++;
                }
            }
        }

        return $generatedCount;
    }
}