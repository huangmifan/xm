<?php

namespace app\api\model;

use think\Model;
use think\model\concern\SoftDelete;

class ComputingProduct extends Model
{
    use SoftDelete;

    protected $table = 'computing_products';
    protected $pk = 'id';

    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = 0;

    protected $type = [
        'price' => 'float',
        'computing_power' => 'float',
        'daily_return_rate' => 'float',
        'duration_days' => 'integer',
        'status' => 'boolean',
        'sort_order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function getStatusTextAttr($value, $data)
    {
        $status = [0 => '下架', 1 => '上架'];
        return $status[$data['status']] ?? '未知';
    }

    public function getDailyReturnAmountAttr($value, $data)
    {
        return $data['price'] * $data['daily_return_rate'];
    }

    public function getTotalReturnAttr($value, $data)
    {
        return $data['price'] * $data['daily_return_rate'] * $data['duration_days'];
    }

    public function getTotalReturnRateAttr($value, $data)
    {
        return $data['daily_return_rate'] * $data['duration_days'];
    }

    public function getFormattedPriceAttr($value, $data)
    {
        return number_format($data['price'], 2);
    }

    public function getFormattedDailyReturnRateAttr($value, $data)
    {
        return ($data['daily_return_rate'] * 100) . '%';
    }

    public function userComputingOrders()
    {
        return $this->hasMany(UserComputingOrder::class, 'product_id');
    }

    public static function getAvailableProducts()
    {
        return self::where('status', 1)
                  ->order('sort_order desc, id desc')
                  ->select();
    }

    public function getSalesCount()
    {
        return $this->userComputingOrders()
                   ->where('pay_status', 1)
                   ->count();
    }

    public function getSalesAmount()
    {
        return $this->userComputingOrders()
                   ->where('pay_status', 1)
                   ->sum('total_amount');
    }
}