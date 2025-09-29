<?php

namespace app\api\controller;

use app\api\model\ComputingProduct;
use app\api\model\UserComputingOrder;
use app\api\model\FundFlow;
use app\api\model\ReferralEarning;
use app\api\validate\ComputingValidate;
use think\facade\Request;
use think\facade\Db;

class Computing extends BaseController
{
    public function products()
    {
        $products = ComputingProduct::getAvailableProducts();

        foreach ($products as &$product) {
            $product = $product->toArray();
            $product['sales_count'] = $product['getSalesCount'] ?? 0;
            $product['daily_return_amount'] = $product['price'] * $product['daily_return_rate'];
            $product['total_return'] = $product['daily_return_amount'] * $product['duration_days'];
            $product['formatted_daily_return_rate'] = ($product['daily_return_rate'] * 100) . '%';
        }

        return $this->success('获取成功', $products);
    }

    public function productDetail()
    {
        $id = Request::param('id');
        if (!$id) {
            return $this->error('产品ID不能为空');
        }

        $product = ComputingProduct::find($id);
        if (!$product || $product->status != 1) {
            return $this->error('产品不存在或已下架');
        }

        $data = $product->toArray();
        $data['sales_count'] = $product->getSalesCount();
        $data['sales_amount'] = $product->getSalesAmount();
        $data['daily_return_amount'] = $product->price * $product->daily_return_rate;
        $data['total_return'] = $data['daily_return_amount'] * $product->duration_days;
        $data['formatted_daily_return_rate'] = ($product->daily_return_rate * 100) . '%';

        return $this->success('获取成功', $data);
    }

    public function purchase()
    {
        $check = $this->requireAuth();
        if ($check) return $check;

        $user = $this->getUser();
        $data = Request::only(['product_id', 'quantity']);

        $validate = new ComputingValidate();
        if (!$validate->scene('purchase')->check($data)) {
            return $this->error($validate->getError());
        }

        $product = ComputingProduct::find($data['product_id']);
        if (!$product || $product->status != 1) {
            return $this->error('产品不存在或已下架');
        }

        $quantity = $data['quantity'] ?? 1;
        $totalAmount = $product->price * $quantity;

        if ($user->available_balance < $totalAmount) {
            return $this->error('余额不足');
        }

        if (!$user->is_verified) {
            return $this->error('请先完成实名认证');
        }

        Db::startTrans();
        try {
            $user->available_balance -= $totalAmount;
            $user->save();

            $orderNo = UserComputingOrder::generateOrderNo();

            $order = new UserComputingOrder();
            $order->order_no = $orderNo;
            $order->user_id = $user->id;
            $order->product_id = $product->id;
            $order->product_name = $product->name;
            $order->computing_power = $product->computing_power * $quantity;
            $order->total_amount = $totalAmount;
            $order->daily_return_rate = $product->daily_return_rate;
            $order->duration_days = $product->duration_days;
            $order->status = 0; // 待支付
            $order->pay_status = 1; // 已支付（使用余额支付）
            $order->pay_time = date('Y-m-d H:i:s');
            $order->save();

            $order->startEarning();

            FundFlow::createFlow($user->id, 'purchase', $totalAmount, '购买算力产品：' . $product->name, $orderNo);

            ReferralEarning::processOrderCommission($order->id);

            Db::commit();

            return $this->success('购买成功', $order->toArray());
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('购买失败：' . $e->getMessage());
        }
    }

    public function orders()
    {
        $check = $this->requireAuth();
        if ($check) return $check;

        $user = $this->getUser();
        $page = Request::param('page', 1);
        $limit = Request::param('limit', 20);
        $status = Request::param('status', '');

        $query = UserComputingOrder::where('user_id', $user->id)->order('created_at desc');

        if ($status !== '') {
            $query->where('status', $status);
        }

        $total = $query->count();
        $orders = $query->page($page, $limit)->with('product')->select();

        foreach ($orders as &$order) {
            $order = $order->toArray();
            $order['daily_earning_amount'] = $order['total_amount'] * $order['daily_return_rate'];
            $order['total_return'] = $order['daily_earning_amount'] * $order['duration_days'];
            $order['progress_percent'] = $this->calculateProgress($order);
            $order['remaining_days'] = $this->calculateRemainingDays($order);
        }

        $statistics = [
            'total_orders' => UserComputingOrder::where('user_id', $user->id)->count(),
            'active_orders' => UserComputingOrder::where('user_id', $user->id)->where('status', 1)->count(),
            'completed_orders' => UserComputingOrder::where('user_id', $user->id)->where('status', 2)->count(),
            'total_amount' => UserComputingOrder::where('user_id', $user->id)->where('pay_status', 1)->sum('total_amount'),
        ];

        $data = [
            'statistics' => $statistics,
            'list' => $this->paginate($orders, $total, $page, $limit)
        ];

        return $this->success('获取成功', $data);
    }

    public function orderDetail()
    {
        $check = $this->requireAuth();
        if ($check) return $check;

        $user = $this->getUser();
        $id = Request::param('id');

        if (!$id) {
            return $this->error('订单ID不能为空');
        }

        $order = UserComputingOrder::where('user_id', $user->id)
                                  ->where('id', $id)
                                  ->with(['product', 'dailyEarnings'])
                                  ->find();

        if (!$order) {
            return $this->error('订单不存在');
        }

        $data = $order->toArray();
        $data['daily_earning_amount'] = $order->total_amount * $order->daily_return_rate;
        $data['total_return'] = $data['daily_earning_amount'] * $order->duration_days;
        $data['progress_percent'] = $this->calculateProgress($data);
        $data['remaining_days'] = $this->calculateRemainingDays($data);
        $data['total_earned'] = $order->getTotalEarnings();
        $data['today_earning'] = $order->getEarningsToday();

        return $this->success('获取成功', $data);
    }

    public function myComputing()
    {
        $check = $this->requireAuth();
        if ($check) return $check;

        $user = $this->getUser();

        $activeOrders = UserComputingOrder::where('user_id', $user->id)
                                         ->where('status', 1)
                                         ->where('pay_status', 1)
                                         ->select();

        $totalComputingPower = 0;
        $totalDailyEarning = 0;
        $orderList = [];

        foreach ($activeOrders as $order) {
            $totalComputingPower += $order->computing_power;
            $dailyEarning = $order->total_amount * $order->daily_return_rate;
            $totalDailyEarning += $dailyEarning;

            $orderList[] = [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'product_name' => $order->product_name,
                'computing_power' => $order->computing_power,
                'daily_earning' => $dailyEarning,
                'total_amount' => $order->total_amount,
                'start_date' => $order->start_date,
                'end_date' => $order->end_date,
                'progress_percent' => $this->calculateProgress($order->toArray()),
                'remaining_days' => $this->calculateRemainingDays($order->toArray())
            ];
        }

        $data = [
            'summary' => [
                'total_computing_power' => $totalComputingPower,
                'total_daily_earning' => $totalDailyEarning,
                'active_orders_count' => count($activeOrders)
            ],
            'orders' => $orderList
        ];

        return $this->success('获取成功', $data);
    }

    private function calculateProgress($order)
    {
        if ($order['status'] != 1 || !$order['start_date']) {
            return 0;
        }

        $startDate = strtotime($order['start_date']);
        $currentDate = time();
        $endDate = strtotime($order['end_date']);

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

    private function calculateRemainingDays($order)
    {
        if ($order['status'] != 1 || !$order['end_date']) {
            return 0;
        }

        $endDate = strtotime($order['end_date']);
        $currentDate = time();

        if ($currentDate >= $endDate) {
            return 0;
        }

        return ceil(($endDate - $currentDate) / 86400);
    }
}