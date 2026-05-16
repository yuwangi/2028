# 随机点名系统

一个功能完整的随机点名系统,支持多班级管理、批量导入学生信息、随机抽选及手动设置抽选顺序。

## 🛠 技术栈

- **前端**: HTML + CSS + JavaScript (原生)
- **后端**: PHP 8.2 + PDO
- **数据库**: MySQL 8.0
- **容器化**: Docker + Docker Compose

## 🚀 启动指南

### 前置要求
- Docker Desktop 已安装并运行

### 启动步骤

1. 克隆或下载项目到本地
2. 在项目根目录执行:
```bash
docker compose up --build
```

3. 等待容器启动完成(首次启动需要下载镜像和初始化数据库,约2-3分钟)
4. 看到以下日志表示启动成功:
```
random_selection_frontend  | ... ready
random_selection_backend   | ... ready  
random_selection_db        | ... ready for connections
```

## 🔗 服务地址

- **前端(用户端)**: http://localhost:3028
- **管理后台**: http://localhost:3028/admin/login.html
- **数据库**: 内部访问,不对外暴露

## 🧪 测试账号

### 管理员账号
- 用户名: `admin`
- 密码: `admin123`

### 测试数据
系统已预置以下测试数据:
- 3个班级: 一班、二班、三班
- 每个班级10名学生(共30名)
- 所有学生均为中文姓名,用于测试中文支持

## 📖 功能说明

### 用户端功能
- 选择班级
- 点击按钮随机抽选学生
- 抽选动画效果
- 自动记录已抽选名单
- 所有学生抽完后自动重置

### 管理端功能

#### 1. 班级管理
- 创建班级
- 查看班级列表
- 删除班级

#### 2. 学生管理
- 手动添加学生
- 批量导入学生(CSV格式)
- 编辑学生信息
- 删除学生
- 按班级筛选

#### 3. 抽选设置
- 查看已抽选/未抽选名单
- 手动设置下次抽选顺序
- 重置抽选记录

#### 4. 管理员管理
- 添加管理员
- 删除管理员
- 查看管理员列表

## 📝 批量导入格式

批量导入学生时,支持 **CSV** 和 **Excel (.xlsx/.xls)** 格式:

```csv
姓名,学号
张三,2024001
李四,2024002
王五,2024003
```

- 第一行为表头
- 第一列为姓名(必填)
- 第二列为学号(必填)

## 🛑 停止服务

在项目根目录执行:
```bash
docker compose down
```

## 🗑️ 清除数据

如需清除所有数据(包括数据库):
```bash
docker compose down -v
```

## 📂 项目结构

```
.
├── backend/              # 后端代码
│   ├── api/             # API接口
│   ├── config/          # 配置文件
│   ├── init/            # 数据库初始化脚本
│   ├── utils/           # 工具类
│   └── Dockerfile       # 后端容器配置
├── frontend/            # 前端代码
│   ├── admin/           # 管理端页面
│   ├── css/             # 样式文件
│   ├── js/              # JavaScript文件
│   ├── index.html       # 用户端页面
│   ├── nginx.conf       # Nginx配置
│   └── Dockerfile       # 前端容器配置
├── docker-compose.yml   # Docker编排配置
├── prompt.md            # 需求文档
└── README.md            # 项目说明
```

## ⚠️ 注意事项

1. 确保端口 3028 未被占用
2. 首次启动需要等待数据库初始化完成
3. 删除班级会同时删除该班级的所有学生和抽选记录
4. 管理员密码已加密存储,无法找回,请妥善保管

## 🔧 故障排查

### 容器启动失败
```bash
# 查看容器日志
docker compose logs

# 查看特定服务日志
docker compose logs frontend
docker compose logs backend
docker compose logs db
```

### 端口冲突
如果 3028 端口被占用,可修改 `docker-compose.yml` 中的端口映射:
```yaml
ports:
  - "3028:80"  # 改为其他端口,如 "3029:80"
```

### 数据库连接失败
等待数据库健康检查通过后再访问系统,通常需要10-20秒。


## ✅ Verification (验证步骤)

您可以按照以下步骤验证核心功能：

1.  **启动与检查**:
    - 执行 `docker compose up --build`，确保无报错。
    - 访问 `http://localhost:3028`，应看到随机点名页面。

2.  **核心业务流程**:
    - 在首页选择一个班级（如“一班”），点击“开始点名”，验证动画和结果显示。
    - 再次点击，确保不重复抽取（直到全班抽完）。

3.  **后台管理**:
    - 访问 `http://localhost:3028/admin/login.html`，使用 `admin`/`admin123` 登录。
    - 进入“学生管理”，尝试添加一个新学生（学号为必填项）。
    - 尝试批量导入（使用项目根目录的 CSV 模板），验证第一次选择文件即可成功。

4.  **环境隔离**:
    - 检查 `docker-compose.yml`，服务均在容器内运行。
    - 项目包含 `.env.example`，配置与代码分离。

## 📄 许可证

MIT License
