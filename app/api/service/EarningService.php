<?php

namespace app\api\service;

use app\api\model\UserComputingOrder;
use app\api\model\DailyEarning;
use app\api\model\ReferralEarning;
use app\api\model\User;
use app\api\model\FundFlow;
use think\facade\Log;
use think\facade\Db;

class EarningService
{
    public static function generateDailyEarnings($date = null)
    {
        if (!$date) {
            $date = date('Y-m-d');
        }

        Log::info("开始生成 {$date} 的每日收益");

        $activeOrders = UserComputingOrder::where('status', 1)
                                         ->where('pay_status', 1)
                                         ->where('start_date', '<=', $date)
                                         ->where('end_date', '>=', $date)
                                         ->select();

        $generatedCount = 0;
        $errorCount = 0;

        foreach ($activeOrders as $order) {
            try {
                $exists = DailyEarning::where('user_id', $order->user_id)
                                    ->where('order_id', $order->id)
                                    ->where('earning_date', $date)
                                    ->find();

                if (!$exists) {
                    $earningAmount = $order->total_amount * $order->daily_return_rate;

                    if (DailyEarning::createDailyEarning(
                        $order->user_id,
                        $order->id,
                        $date,
                        $order->computing_power,
                        $order->daily_return_rate,
                        $earningAmount
                    )) {
                        $generatedCount++;
                    } else {
                        $errorCount++;
                    }
                }
            } catch (\Exception $e) {
                Log::error("生成每日收益失败: 订单ID {$order->id}, 错误: " . $e->getMessage());
                $errorCount++;
            }
        }

        Log::info("每日收益生成完成: 成功 {$generatedCount} 条, 失败 {$errorCount} 条");

        return [
            'generated' => $generatedCount,
            'errors' => $errorCount,
            'total_orders' => count($activeOrders)
        ];
    }

    public static function distributeDailyEarnings($date = null)
    {
        if (!$date) {
            $date = date('Y-m-d', strtotime('-1 day')); // 发放前一天的收益
        }

        Log::info("开始发放 {$date} 的每日收益");

        $earnings = DailyEarning::where('earning_date', $date)
                               ->where('status', 0)
                               ->with('user')
                               ->select();

        $distributedCount = 0;
        $errorCount = 0;

        Db::startTrans();
        try {
            foreach ($earnings as $earning) {
                if ($earning->distribute()) {
                    $distributedCount++;
                } else {
                    $errorCount++;
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error("批量发放每日收益失败: " . $e->getMessage());
            return [
                'distributed' => 0,
                'errors' => count($earnings),
                'total_earnings' => count($earnings)
            ];
        }

        Log::info("每日收益发放完成: 成功 {$distributedCount} 条, 失败 {$errorCount} 条");

        return [
            'distributed' => $distributedCount,
            'errors' => $errorCount,
            'total_earnings' => count($earnings)
        ];
    }

    public static function distributeReferralEarnings()
    {
        Log::info("开始发放推广收益");

        $earnings = ReferralEarning::where('status', 0)
                                  ->with('referrer')
                                  ->select();

        $distributedCount = 0;
        $errorCount = 0;

        Db::startTrans();
        try {
            foreach ($earnings as $earning) {
                if ($earning->distribute()) {
                    $distributedCount++;
                } else {
                    $errorCount++;
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error("批量发放推广收益失败: " . $e->getMessage());
            return [
                'distributed' => 0,
                'errors' => count($earnings),
                'total_earnings' => count($earnings)
            ];
        }

        Log::info("推广收益发放完成: 成功 {$distributedCount} 条, 失败 {$errorCount} 条");

        return [
            'distributed' => $distributedCount,
            'errors' => $errorCount,
            'total_earnings' => count($earnings)
        ];
    }

    public static function checkExpiredOrders()
    {
        Log::info("开始检查到期订单");

        $today = date('Y-m-d');
        $expiredOrders = UserComputingOrder::where('status', 1)
                                          ->where('end_date', '<', $today)
                                          ->select();

        $completedCount = 0;

        foreach ($expiredOrders as $order) {
            try {
                $order->status = 2; // 已完成
                $order->save();

                $totalEarnings = $order->getTotalEarnings();
                if ($totalEarnings > 0) {
                    $order->total_earnings = $totalEarnings;
                    $order->save();
                }

                $completedCount++;
            } catch (\Exception $e) {
                Log::error("完成订单失败: 订单ID {$order->id}, 错误: " . $e->getMessage());
            }
        }

        Log::info("到期订单检查完成: 完成 {$completedCount} 个订单");

        return [
            'completed' => $completedCount,
            'total_expired' => count($expiredOrders)
        ];
    }

    public static function calculateUserStatistics()
    {
        Log::info("开始计算用户统计数据");

        $users = User::where('status', 1)->select();
        $updatedCount = 0;

        foreach ($users as $user) {
            try {
                $totalEarnings = DailyEarning::where('user_id', $user->id)
                                            ->where('status', 1)
                                            ->sum('earning_amount');

                $totalCommissions = ReferralEarning::where('referrer_id', $user->id)
                                                  ->where('status', 1)
                                                  ->sum('commission_amount');

                $calculatedTotal = $totalEarnings + $totalCommissions;

                if ($user->total_earnings != $calculatedTotal) {
                    $user->total_earnings = $calculatedTotal;
                    $user->save();
                    $updatedCount++;
                }
            } catch (\Exception $e) {
                Log::error("更新用户统计失败: 用户ID {$user->id}, 错误: " . $e->getMessage());
            }
        }

        Log::info("用户统计计算完成: 更新 {$updatedCount} 个用户");

        return [
            'updated' => $updatedCount,
            'total_users' => count($users)
        ];
    }

    public static function runDailyTasks()
    {
        Log::info("开始执行每日任务");

        $results = [];

        // 1. 生成当日收益
        $results['generate_earnings'] = self::generateDailyEarnings();

        // 2. 发放昨日收益
        $results['distribute_daily'] = self::distributeDailyEarnings();

        // 3. 发放推广收益
        $results['distribute_referral'] = self::distributeReferralEarnings();

        // 4. 检查到期订单
        $results['check_expired'] = self::checkExpiredOrders();

        // 5. 更新用户统计
        $results['update_statistics'] = self::calculateUserStatistics();

        Log::info("每日任务执行完成", $results);

        return $results;
    }

    public static function getPlatformStatistics($startDate = null, $endDate = null)
    {
        if (!$startDate) {
            $startDate = date('Y-m-01'); // 本月第一天
        }
        if (!$endDate) {
            $endDate = date('Y-m-d'); // 今天
        }

        // 用户统计
        $totalUsers = User::count();
        $newUsers = User::where('created_at', 'between', [$startDate, $endDate])->count();
        $activeUsers = User::where('status', 1)->count();

        // 订单统计
        $totalOrders = UserComputingOrder::where('pay_status', 1)->count();
        $newOrders = UserComputingOrder::where('pay_status', 1)
                                      ->where('created_at', 'between', [$startDate, $endDate])
                                      ->count();
        $totalSales = UserComputingOrder::where('pay_status', 1)->sum('total_amount');

        // 收益统计
        $totalEarnings = DailyEarning::where('status', 1)->sum('earning_amount');
        $periodEarnings = DailyEarning::where('status', 1)
                                    ->where('earning_date', 'between', [$startDate, $endDate])
                                    ->sum('earning_amount');

        // 推广统计
        $totalCommissions = ReferralEarning::where('status', 1)->sum('commission_amount');
        $periodCommissions = ReferralEarning::where('status', 1)
                                           ->where('created_at', 'between', [$startDate, $endDate])
                                           ->sum('commission_amount');

        // 提现统计
        $withdrawalStats = \app\api\model\WithdrawalRequest::getStatistics($startDate, $endDate);

        return [
            'users' => [
                'total' => $totalUsers,
                'new' => $newUsers,
                'active' => $activeUsers
            ],
            'orders' => [
                'total' => $totalOrders,
                'new' => $newOrders,
                'sales' => $totalSales
            ],
            'earnings' => [
                'total' => $totalEarnings,
                'period' => $periodEarnings
            ],
            'commissions' => [
                'total' => $totalCommissions,
                'period' => $periodCommissions
            ],
            'withdrawals' => $withdrawalStats,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ]
        ];
    }
}