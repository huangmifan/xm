-- 算力管理平台数据库表结构设计
-- 数据库：computing_power_platform

-- 1. 用户表
CREATE TABLE `users` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '用户ID',
    `username` varchar(50) NOT NULL COMMENT '用户名',
    `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
    `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
    `password` varchar(255) NOT NULL COMMENT '密码',
    `real_name` varchar(50) DEFAULT NULL COMMENT '真实姓名',
    `id_card` varchar(20) DEFAULT NULL COMMENT '身份证号',
    `avatar` varchar(255) DEFAULT NULL COMMENT '头像',
    `status` tinyint(1) DEFAULT 1 COMMENT '状态：0-禁用，1-正常',
    `is_verified` tinyint(1) DEFAULT 0 COMMENT '实名认证：0-未认证，1-已认证',
    `invitation_code` varchar(20) DEFAULT NULL COMMENT '邀请码',
    `parent_id` int(11) DEFAULT 0 COMMENT '推荐人ID',
    `level` tinyint(1) DEFAULT 1 COMMENT '代理等级：1-5级',
    `commission_rate` decimal(5,2) DEFAULT 0.00 COMMENT '提成比例',
    `total_earnings` decimal(15,2) DEFAULT 0.00 COMMENT '总收益',
    `available_balance` decimal(15,2) DEFAULT 0.00 COMMENT '可用余额',
    `frozen_balance` decimal(15,2) DEFAULT 0.00 COMMENT '冻结余额',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '注册时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`),
    UNIQUE KEY `phone` (`phone`),
    UNIQUE KEY `email` (`email`),
    UNIQUE KEY `invitation_code` (`invitation_code`),
    KEY `parent_id` (`parent_id`),
    KEY `level` (`level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- 2. 算力产品表
CREATE TABLE `computing_products` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '产品ID',
    `name` varchar(100) NOT NULL COMMENT '产品名称',
    `description` text COMMENT '产品描述',
    `price` decimal(10,2) NOT NULL COMMENT '产品价格',
    `computing_power` decimal(10,2) NOT NULL COMMENT '算力值',
    `daily_return_rate` decimal(5,4) NOT NULL COMMENT '日收益率',
    `duration_days` int(11) NOT NULL COMMENT '收益天数',
    `status` tinyint(1) DEFAULT 1 COMMENT '状态：0-下架，1-上架',
    `sort_order` int(11) DEFAULT 0 COMMENT '排序',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='算力产品表';

-- 3. 用户算力订单表
CREATE TABLE `user_computing_orders` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '订单ID',
    `order_no` varchar(50) NOT NULL COMMENT '订单号',
    `user_id` int(11) UNSIGNED NOT NULL COMMENT '用户ID',
    `product_id` int(11) UNSIGNED NOT NULL COMMENT '产品ID',
    `product_name` varchar(100) NOT NULL COMMENT '产品名称',
    `computing_power` decimal(10,2) NOT NULL COMMENT '购买算力',
    `total_amount` decimal(10,2) NOT NULL COMMENT '订单金额',
    `daily_return_rate` decimal(5,4) NOT NULL COMMENT '日收益率',
    `duration_days` int(11) NOT NULL COMMENT '收益天数',
    `start_date` date DEFAULT NULL COMMENT '开始收益日期',
    `end_date` date DEFAULT NULL COMMENT '结束收益日期',
    `total_earnings` decimal(10,2) DEFAULT 0.00 COMMENT '总收益',
    `status` tinyint(1) DEFAULT 0 COMMENT '状态：0-待支付，1-运行中，2-已完成，3-已取消',
    `pay_status` tinyint(1) DEFAULT 0 COMMENT '支付状态：0-未支付，1-已支付',
    `pay_time` timestamp NULL DEFAULT NULL COMMENT '支付时间',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `order_no` (`order_no`),
    KEY `user_id` (`user_id`),
    KEY `product_id` (`product_id`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户算力订单表';

-- 4. 每日收益记录表
CREATE TABLE `daily_earnings` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID',
    `user_id` int(11) UNSIGNED NOT NULL COMMENT '用户ID',
    `order_id` int(11) UNSIGNED NOT NULL COMMENT '订单ID',
    `earning_date` date NOT NULL COMMENT '收益日期',
    `computing_power` decimal(10,2) NOT NULL COMMENT '算力值',
    `daily_rate` decimal(5,4) NOT NULL COMMENT '当日收益率',
    `earning_amount` decimal(10,2) NOT NULL COMMENT '收益金额',
    `status` tinyint(1) DEFAULT 0 COMMENT '状态：0-未发放，1-已发放',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_order_date` (`user_id`,`order_id`,`earning_date`),
    KEY `user_id` (`user_id`),
    KEY `order_id` (`order_id`),
    KEY `earning_date` (`earning_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='每日收益记录表';

-- 5. 推广收益记录表
CREATE TABLE `referral_earnings` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID',
    `referrer_id` int(11) UNSIGNED NOT NULL COMMENT '推荐人ID',
    `referee_id` int(11) UNSIGNED NOT NULL COMMENT '被推荐人ID',
    `order_id` int(11) UNSIGNED NOT NULL COMMENT '订单ID',
    `level` tinyint(1) NOT NULL COMMENT '代理等级',
    `commission_rate` decimal(5,2) NOT NULL COMMENT '提成比例',
    `base_amount` decimal(10,2) NOT NULL COMMENT '基础金额',
    `commission_amount` decimal(10,2) NOT NULL COMMENT '提成金额',
    `status` tinyint(1) DEFAULT 0 COMMENT '状态：0-未发放，1-已发放',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `referrer_id` (`referrer_id`),
    KEY `referee_id` (`referee_id`),
    KEY `order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='推广收益记录表';

-- 6. 资金流水表
CREATE TABLE `fund_flows` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID',
    `user_id` int(11) UNSIGNED NOT NULL COMMENT '用户ID',
    `type` varchar(20) NOT NULL COMMENT '类型：recharge-充值，withdraw-提现，earning-收益，commission-推广奖励，purchase-购买',
    `amount` decimal(15,2) NOT NULL COMMENT '金额',
    `balance_before` decimal(15,2) NOT NULL COMMENT '变动前余额',
    `balance_after` decimal(15,2) NOT NULL COMMENT '变动后余额',
    `order_no` varchar(50) DEFAULT NULL COMMENT '关联订单号',
    `description` varchar(255) DEFAULT NULL COMMENT '描述',
    `status` tinyint(1) DEFAULT 1 COMMENT '状态：0-失败，1-成功',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    KEY `type` (`type`),
    KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='资金流水表';

-- 7. 提现申请表
CREATE TABLE `withdrawal_requests` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID',
    `user_id` int(11) UNSIGNED NOT NULL COMMENT '用户ID',
    `amount` decimal(10,2) NOT NULL COMMENT '提现金额',
    `fee` decimal(10,2) DEFAULT 0.00 COMMENT '手续费',
    `actual_amount` decimal(10,2) NOT NULL COMMENT '实际到账金额',
    `bank_name` varchar(100) DEFAULT NULL COMMENT '银行名称',
    `bank_account` varchar(50) DEFAULT NULL COMMENT '银行账号',
    `account_holder` varchar(50) DEFAULT NULL COMMENT '账户持有人',
    `status` tinyint(1) DEFAULT 0 COMMENT '状态：0-待审核，1-审核通过，2-审核拒绝，3-已转账',
    `admin_remark` varchar(255) DEFAULT NULL COMMENT '管理员备注',
    `processed_at` timestamp NULL DEFAULT NULL COMMENT '处理时间',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '申请时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='提现申请表';

-- 8. 系统配置表
CREATE TABLE `system_configs` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID',
    `config_key` varchar(50) NOT NULL COMMENT '配置键',
    `config_value` text NOT NULL COMMENT '配置值',
    `description` varchar(255) DEFAULT NULL COMMENT '描述',
    `group_name` varchar(50) DEFAULT 'system' COMMENT '配置分组',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `config_key` (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统配置表';

-- 9. 管理员表
CREATE TABLE `admins` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '管理员ID',
    `username` varchar(50) NOT NULL COMMENT '用户名',
    `password` varchar(255) NOT NULL COMMENT '密码',
    `real_name` varchar(50) DEFAULT NULL COMMENT '真实姓名',
    `avatar` varchar(255) DEFAULT NULL COMMENT '头像',
    `role` varchar(20) DEFAULT 'admin' COMMENT '角色',
    `status` tinyint(1) DEFAULT 1 COMMENT '状态：0-禁用，1-正常',
    `last_login_at` timestamp NULL DEFAULT NULL COMMENT '最后登录时间',
    `last_login_ip` varchar(20) DEFAULT NULL COMMENT '最后登录IP',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员表';

-- 10. 关键词表
CREATE TABLE `keywords` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID',
    `keyword` varchar(100) NOT NULL COMMENT '关键词',
    `category` varchar(50) DEFAULT NULL COMMENT '分类',
    `search_volume` int(11) DEFAULT 0 COMMENT '搜索量',
    `competition` decimal(3,2) DEFAULT 0.00 COMMENT '竞争度',
    `status` tinyint(1) DEFAULT 1 COMMENT '状态：0-禁用，1-启用',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `keyword` (`keyword`),
    KEY `category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='关键词表';

-- 插入默认数据
INSERT INTO `system_configs` (`config_key`, `config_value`, `description`, `group_name`) VALUES
('site_name', '算力管理平台', '网站名称', 'basic'),
('commission_rates', '{"level_1": 70, "level_2": 2, "level_3": 1, "level_4": 1, "level_5": 1}', '各级代理提成比例', 'commission'),
('withdrawal_fee_rate', '0.01', '提现手续费率', 'withdrawal'),
('min_withdrawal_amount', '100', '最小提现金额', 'withdrawal'),
('max_withdrawal_amount', '50000', '最大提现金额', 'withdrawal');

-- 插入默认管理员账号 (密码: admin123)
INSERT INTO `admins` (`username`, `password`, `real_name`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 'super_admin');