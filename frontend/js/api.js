/**
 * API 调用封装
 */

const API_BASE = '/api';

const API = {
    // 通用请求方法
    async request(url, options = {}) {
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json'
            }
        };
        
        const config = { ...defaultOptions, ...options };
        
        try {
            const response = await fetch(API_BASE + url, config);
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || '请求失败');
            }
            
            return data;
        } catch (error) {
            throw error;
        }
    },
    
    // GET 请求
    async get(url) {
        return this.request(url, { method: 'GET' });
    },
    
    // POST 请求
    async post(url, data) {
        return this.request(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    },
    
    // PUT 请求
    async put(url, data) {
        return this.request(url, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },
    
    // DELETE 请求
    async delete(url) {
        return this.request(url, { method: 'DELETE' });
    },
    
    // 文件上传
    async upload(url, formData) {
        try {
            const response = await fetch(API_BASE + url, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || '上传失败');
            }
            
            return data;
        } catch (error) {
            throw error;
        }
    },
    
    // 认证相关
    auth: {
        login(username, password) {
            return API.post('/login.php', { username, password });
        },
        
        logout() {
            return API.post('/logout.php');
        },
        
        checkAuth() {
            return API.get('/check-auth.php');
        }
    },
    
    // 班级管理
    classes: {
        list() {
            return API.get('/classes.php');
        },
        
        create(name) {
            return API.post('/classes.php', { name });
        },
        
        delete(id) {
            return API.delete(`/classes.php?id=${id}`);
        }
    },
    
    // 学生管理
    students: {
        list(classId) {
            const url = classId ? `/students.php?class_id=${classId}` : '/students.php';
            return API.get(url);
        },
        
        create(classId, name, studentNo) {
            return API.post('/students.php', { class_id: classId, name, student_no: studentNo });
        },
        
        batchCreate(classId, students) {
            return API.post('/students.php', { class_id: classId, students });
        },
        
        update(id, name, studentNo, classId) {
            return API.put('/students.php', { id, name, student_no: studentNo, class_id: classId });
        },
        
        delete(id) {
            return API.delete(`/students.php?id=${id}`);
        },
        
        import(classId, file) {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('class_id', classId);
            return API.upload('/students/import.php', formData);
        }
    },
    
    // 抽选功能
    selection: {
        select(classId) {
            return API.post('/select.php', { class_id: classId });
        },
        
        getStatus(classId) {
            return API.get(`/selection-status.php?class_id=${classId}`);
        },
        
        setNext(classId, selections) {
            return API.post('/set-next-selection.php', { class_id: classId, selections });
        },
        
        clearNext(classId) {
            return API.delete(`/set-next-selection.php?class_id=${classId}`);
        },
        
        reset(classId) {
            return API.post('/reset-selection.php', { class_id: classId });
        }
    },
    
    // 管理员管理
    admins: {
        list() {
            return API.get('/admins.php');
        },
        
        create(username, password) {
            return API.post('/admins.php', { username, password });
        },
        
        delete(id) {
            return API.delete(`/admins.php?id=${id}`);
        }
    }
};

// 导出到全局
window.API = API;
