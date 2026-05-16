-- 随机点名系统数据库初始化脚本
-- 字符集: utf8mb4
SET NAMES utf8mb4;

-- 创建数据库
CREATE DATABASE IF NOT EXISTS dm123 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dm123;

-- 管理员表
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE COMMENT '用户名',
    password VARCHAR(255) NOT NULL COMMENT '密码(加密)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员表';

-- 班级表
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT '班级名称',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='班级表';

-- 学生表
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL COMMENT '班级ID',
    name VARCHAR(50) NOT NULL COMMENT '学生姓名',
    student_no VARCHAR(50) NOT NULL COMMENT '学号',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    INDEX idx_class_id (class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='学生表';

-- 抽选记录表
CREATE TABLE IF NOT EXISTS selection_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL COMMENT '班级ID',
    student_id INT NOT NULL COMMENT '学生ID',
    selected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '抽选时间',
    is_manual TINYINT(1) DEFAULT 0 COMMENT '是否手动设置',
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_class_id (class_id),
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='抽选记录表';

-- 下次抽选设置表
CREATE TABLE IF NOT EXISTS next_selection (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL COMMENT '班级ID',
    student_id INT NOT NULL COMMENT '学生ID',
    order_index INT NOT NULL COMMENT '抽选顺序',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_class_order (class_id, order_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='下次抽选设置表';

-- 插入默认管理员账号: admin / admin123
-- 使用 PHP password_hash('admin123', PASSWORD_DEFAULT) 生成的哈希
INSERT INTO admins (username, password) VALUES 
('admin', '$2y$10$Mgz5JSWFfyT7MW9qB/QCLejN2ZT2D7t1wCenGPN58u1XCQV0Pqsb6');

-- 插入测试班级
INSERT INTO classes (name) VALUES 
('一班'),
('二班'),
('三班');

-- 插入测试学生数据(一班)
INSERT INTO students (class_id, name, student_no) VALUES 
(1, '张伟', '2024001'),
(1, '王芳', '2024002'),
(1, '李娜', '2024003'),
(1, '刘洋', '2024004'),
(1, '陈静', '2024005'),
(1, '杨帆', '2024006'),
(1, '赵敏', '2024007'),
(1, '孙强', '2024008'),
(1, '周杰', '2024009'),
(1, '吴磊', '2024010');

-- 插入测试学生数据(二班)
INSERT INTO students (class_id, name, student_no) VALUES 
(2, '郑爽', '2024011'),
(2, '冯婷', '2024012'),
(2, '何超', '2024013'),
(2, '许晴', '2024014'),
(2, '曹雪', '2024015'),
(2, '袁华', '2024016'),
(2, '邓丽', '2024017'),
(2, '韩梅', '2024018'),
(2, '唐诗', '2024019'),
(2, '宋词', '2024020');

-- 插入测试学生数据(三班)
INSERT INTO students (class_id, name, student_no) VALUES 
(3, '马云', '2024021'),
(3, '马化腾', '2024022'),
(3, '李彦宏', '2024023'),
(3, '刘强东', '2024024'),
(3, '雷军', '2024025'),
(3, '张一鸣', '2024026'),
(3, '王兴', '2024027'),
(3, '程维', '2024028'),
(3, '黄峥', '2024029'),
(3, '沈南鹏', '2024030');
