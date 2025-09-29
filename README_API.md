# 算力管理平台 API 文档

## 项目简介

基于ThinkPHP6开发的算力管理平台后端API系统，支持多级代理分销、算力产品管理、收益分配等核心功能。

## 技术栈

- **后端**: ThinkPHP 6.x
- **数据库**: MySQL 5.7+
- **缓存**: Redis
- **前端**: Flutter (移动端) + Vue3 Element Plus (管理后台)

## 项目结构

```
thinkphp/
├── app/
│   ├── api/                    # API应用
│   │   ├── controller/         # 控制器
│   │   ├── model/             # 模型
│   │   ├── validate/          # 验证器
│   │   ├── service/           # 服务层
│   │   └── command/           # 命令行任务
│   └── admin/                 # 管理后台应用
│       ├── controller/        # 控制器
│       ├── model/            # 模型
│       └── validate/         # 验证器
├── config/                    # 配置文件
├── route/                     # 路由文件
├── database_schema.sql        # 数据库结构
└── README_API.md             # API文档
```

## 数据库安装

1. 创建数据库
```sql
CREATE DATABASE computing_power_platform DEFAULT CHARSET=utf8mb4;
```

2. 导入数据库结构
```bash
mysql -u root -p computing_power_platform < database_schema.sql
```

## 核心功能模块

### 1. 用户系统 (app/api/controller/Auth.php)

#### 用户注册
- **接口**: `POST /api/auth/register`
- **功能**: 用户注册，支持邀请码推荐
- **参数**: username, password, phone, email, invitation_code

#### 用户登录
- **接口**: `POST /api/auth/login`
- **功能**: 用户登录验证
- **参数**: account, password

#### 实名认证
- **接口**: `POST /api/auth/verify`
- **功能**: 用户实名认证
- **参数**: real_name, id_card

### 2. 算力管理 (app/api/controller/Computing.php)

#### 算力产品列表
- **接口**: `GET /api/computing/products`
- **功能**: 获取可用算力产品列表

#### 购买算力
- **接口**: `POST /api/computing/purchase`
- **功能**: 购买算力产品
- **参数**: product_id, quantity

#### 我的算力订单
- **接口**: `GET /api/computing/orders`
- **功能**: 查看用户算力订单列表

### 3. 收益系统 (app/api/controller/User.php)

#### 用户仪表盘
- **接口**: `GET /api/user/dashboard`
- **功能**: 获取用户概览数据

#### 收益记录
- **接口**: `GET /api/user/earnings`
- **功能**: 查看每日收益记录

#### 推广收益
- **接口**: `GET /api/user/commissions`
- **功能**: 查看推广佣金记录

#### 申请提现
- **接口**: `POST /api/user/withdraw`
- **功能**: 申请资金提现
- **参数**: amount, bank_info

### 4. 团队管理

#### 我的团队
- **接口**: `GET /api/user/team`
- **功能**: 查看推荐团队成员

## 代理等级体系

| 等级 | 提成比例 |
|------|----------|
| 一级代理 | 70% |
| 二级代理 | 2% |
| 三级代理 | 1% |
| 四级代理 | 1% |
| 五级代理 | 1% |

## 管理后台功能

### 1. 仪表盘 (app/admin/controller/Dashboard.php)
- 平台统计数据
- 用户增长趋势
- 订单趋势分析
- 产品销售统计

### 2. 用户管理
- 用户列表查询
- 用户状态管理
- 用户详情查看
- 用户团队结构

### 3. 产品管理
- 算力产品CRUD
- 产品上下架管理
- 产品销售统计

### 4. 订单管理
- 订单列表查询
- 订单状态管理
- 订单统计分析

### 5. 收益管理
- 每日收益发放
- 推广收益分配
- 收益统计报表

### 6. 提现管理
- 提现申请审核
- 提现状态更新
- 提现统计报表

## 定时任务

### 收益分配任务
```bash
# 执行每日收益分配任务
php think earning:task
```

任务包括：
1. 生成当日收益记录
2. 发放昨日收益
3. 分配推广佣金
4. 检查到期订单
5. 更新用户统计

建议设置Cron定时任务：
```cron
# 每日凌晨1点执行收益分配
0 1 * * * cd /path/to/thinkphp && php think earning:task
```

## API认证

使用JWT令牌进行用户认证：

1. 用户登录后获取token
2. 后续请求在Header中携带token：
   ```
   Authorization: Bearer {token}
   或
   token: {token}
   ```

## 响应格式

```json
{
  "code": 1,          // 1-成功，0-失败
  "msg": "操作成功",    // 响应消息
  "data": {},         // 响应数据
  "timestamp": 1234567890
}
```

## 安全特性

1. **密码加密**: 使用PHP password_hash()函数
2. **JWT认证**: 安全的令牌认证机制
3. **参数验证**: 严格的输入参数验证
4. **SQL注入防护**: 使用ORM操作防止SQL注入
5. **权限控制**: 基于角色的权限管理

## 部署建议

1. **环境要求**:
   - PHP 7.2+
   - MySQL 5.7+
   - Redis
   - Composer

2. **性能优化**:
   - 启用OPcache
   - 使用Redis缓存
   - 数据库索引优化
   - API响应缓存

3. **监控日志**:
   - 错误日志记录
   - API访问日志
   - 性能监控
   - 安全审计

## 开发规范

1. **代码结构**: 遵循MVC架构模式
2. **命名规范**: 遵循PSR规范
3. **注释文档**: 完善的代码注释
4. **错误处理**: 统一的异常处理机制
5. **数据验证**: 严格的输入验证

## 联系方式

- 开发团队: 算力管理平台开发组
- 技术支持: 请提交Issue到项目仓库
- 数据库配置: 192.168.1.9:21 (账号: kj, 密码: PRLSAMLd2PNCr2Wx)