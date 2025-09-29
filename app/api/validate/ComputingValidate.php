<?php

namespace app\api\validate;

use think\Validate;

class ComputingValidate extends Validate
{
    protected $rule = [
        'product_id' => 'require|integer|gt:0',
        'quantity' => 'integer|gt:0|lt:100',
        'name' => 'require|length:2,50',
        'price' => 'require|float|gt:0',
        'computing_power' => 'require|float|gt:0',
        'daily_return_rate' => 'require|float|between:0,1',
        'duration_days' => 'require|integer|between:1,365',
        'description' => 'length:0,500',
        'sort_order' => 'integer|egt:0'
    ];

    protected $message = [
        'product_id.require' => '产品ID不能为空',
        'product_id.integer' => '产品ID必须为整数',
        'product_id.gt' => '产品ID必须大于0',
        'quantity.integer' => '购买数量必须为整数',
        'quantity.gt' => '购买数量必须大于0',
        'quantity.lt' => '购买数量不能超过99',
        'name.require' => '产品名称不能为空',
        'name.length' => '产品名称长度必须在2-50个字符之间',
        'price.require' => '产品价格不能为空',
        'price.float' => '产品价格必须为数字',
        'price.gt' => '产品价格必须大于0',
        'computing_power.require' => '算力值不能为空',
        'computing_power.float' => '算力值必须为数字',
        'computing_power.gt' => '算力值必须大于0',
        'daily_return_rate.require' => '日收益率不能为空',
        'daily_return_rate.float' => '日收益率必须为数字',
        'daily_return_rate.between' => '日收益率必须在0-1之间',
        'duration_days.require' => '收益天数不能为空',
        'duration_days.integer' => '收益天数必须为整数',
        'duration_days.between' => '收益天数必须在1-365天之间',
        'description.length' => '产品描述长度不能超过500个字符',
        'sort_order.integer' => '排序必须为整数',
        'sort_order.egt' => '排序不能为负数'
    ];

    protected $scene = [
        'purchase' => ['product_id', 'quantity'],
        'create' => ['name', 'price', 'computing_power', 'daily_return_rate', 'duration_days', 'description', 'sort_order'],
        'update' => ['name', 'price', 'computing_power', 'daily_return_rate', 'duration_days', 'description', 'sort_order']
    ];

    protected function scenePurchase()
    {
        return $this->append('quantity', 'require');
    }
}