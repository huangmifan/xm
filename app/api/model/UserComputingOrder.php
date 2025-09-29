<?php

namespace app\api\model;

use think\Model;

class UserComputingOrder extends Model
{
    protected $table = 'user_computing_orders';
    protected $pk = 'id';

    protected $type = [
        'computing_power' => 'float',
        'total_amount' => 'float',
        'daily_return_rate' => 'float',
        'duration_days' => 'integer',
        'total_earnings' => 'float',
        'status' => 'integer',
        'pay_status' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'pay_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function getStatusTextAttr($value, $data)
    {
        $status = [0 => '待支付', 1 => '运行中', 2 => '已完成', 3 => '已取消'];
        return $status[$data['status']] ?? '未知';
    }

    public function getPayStatusTextAttr($value, $data)
    {
        return $data['pay_status'] ? '已支付' : '未支付';
    }

    public function getDailyEarningAmountAttr($value, $data)
    {
        return $data['total_amount'] * $data['daily_return_rate'];
    }

    public function getProgressPercentAttr($value, $data)
    {
        if ($data['status'] != 1 || !$data['start_date']) {
            return 0;
        }

        $startDate = strtotime($data['start_date']);
        $currentDate = time();
        $endDate = strtotime($data['end_date']);

        if ($currentDate < $startDate) {
            return 0;
        }

        if ($currentDate >= $endDate) {
            return 100;
        }

        $totalDays = ($endDate - $startDate) / 86400;
        $passedDays = ($currentDate - $startDate) / 86400;

        return round(($passedDays / $totalDays) * 100, 2);
    }

    public function getRemainingDaysAttr($value, $data)
    {
        if ($data['status'] != 1 || !$data['end_date']) {
            return 0;
        }

        $endDate = strtotime($data['end_date']);
        $currentDate = time();

        if ($currentDate >= $endDate) {
            return 0;
        }

        return ceil(($endDate - $currentDate) / 86400);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product()
    {
        return $this->belongsTo(ComputingProduct::class, 'product_id');
    }

    public function dailyEarnings()
    {
        return $this->hasMany(DailyEarning::class, 'order_id');
    }

    public function referralEarnings()
    {
        return $this->hasMany(ReferralEarning::class, 'order_id');
    }

    public static function generateOrderNo()
    {
        return 'CP' . date('YmdHis') . mt_rand(1000, 9999);
    }

    public function startEarning()
    {
        $this->status = 1;
        $this->start_date = date('Y-m-d');
        $this->end_date = date('Y-m-d', strtotime('+' . $this->duration_days . ' days'));
        return $this->save();
    }

    public function completeOrder()
    {
        $this->status = 2;
        return $this->save();
    }

    public function cancelOrder()
    {
        $this->status = 3;
        return $this->save();
    }

    public function isActive()
    {
        return $this->status == 1 &&
               $this->pay_status == 1 &&
               $this->start_date &&
               strtotime($this->end_date) >= time();
    }

    public function getTotalEarnings()
    {
        return $this->dailyEarnings()->sum('earning_amount');
    }

    public function getEarningsToday()
    {
        return $this->dailyEarnings()
                   ->where('earning_date', date('Y-m-d'))
                   ->where('status', 1)
                   ->sum('earning_amount');
    }
}