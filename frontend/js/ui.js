/**
 * UI 组件库
 */

// Toast 提示
const Toast = {
    container: null,
    
    init() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.className = 'toast-container';
            document.body.appendChild(this.container);
        }
    },
    
    show(message, type = 'info', duration = 3000) {
        this.init();
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        
        const icons = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        };
        
        toast.innerHTML = `
            <span class="toast-icon">${icons[type] || icons.info}</span>
            <span class="toast-message">${message}</span>
        `;
        
        this.container.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideIn 0.3s ease-out reverse';
            setTimeout(() => {
                this.container.removeChild(toast);
            }, 300);
        }, duration);
    },
    
    success(message, duration) {
        this.show(message, 'success', duration);
    },
    
    error(message, duration) {
        this.show(message, 'error', duration);
    },
    
    warning(message, duration) {
        this.show(message, 'warning', duration);
    },
    
    info(message, duration) {
        this.show(message, 'info', duration);
    }
};

// Modal 对话框
const Modal = {
    show(options) {
        const {
            title = '提示',
            content = '',
            confirmText = '确定',
            cancelText = '取消',
            onConfirm = () => {},
            onCancel = () => {},
            showCancel = true
        } = options;
        
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        
        const modal = document.createElement('div');
        modal.className = 'modal';
        
        modal.innerHTML = `
            <div class="modal-header">${title}</div>
            <div class="modal-body">${content}</div>
            <div class="modal-footer">
                ${showCancel ? `<button class="btn btn-secondary modal-cancel">${cancelText}</button>` : ''}
                <button class="btn btn-primary modal-confirm">${confirmText}</button>
            </div>
        `;
        
        overlay.appendChild(modal);
        document.body.appendChild(overlay);
        
        const close = () => {
            overlay.style.animation = 'fadeIn 0.2s ease-out reverse';
            setTimeout(() => {
                if (document.body.contains(overlay)) {
                    document.body.removeChild(overlay);
                }
            }, 200);
        };
        
        const confirmBtn = modal.querySelector('.modal-confirm');
        const cancelBtn = modal.querySelector('.modal-cancel');
        
        confirmBtn.addEventListener('click', async () => {
            // 支持异步验证：如果 onConfirm 返回 false (或 Promise<false>)，则不关闭
            // 如果抛出错误，也不关闭
            try {
                confirmBtn.disabled = true; // 防止重复点击
                const result = await onConfirm();
                
                if (result !== false) {
                    close();
                }
            } catch (e) {
                console.error(e);
                // 验证失败，保持弹窗打开
                // 如果是 Error 对象且有 message，可以考虑显示（通过 Toast 已经在业务层处理了）
            } finally {
                 confirmBtn.disabled = false;
            }
        });
        
        if (cancelBtn) {
            cancelBtn.addEventListener('click', () => {
                onCancel();
                close();
            });
        }
        
        // 点击遮罩层不关闭（增强健壮性，防止误触）
        // overlay.addEventListener('click', (e) => {
        //    if (e.target === overlay) {
        //        onCancel();
        //        close();
        //    }
        // });
    },
    
    confirm(title, content, onConfirm, onCancel) {
        this.show({
            title,
            content,
            confirmText: '确定',
            cancelText: '取消',
            onConfirm,
            onCancel,
            showCancel: true
        });
    },
    
    alert(title, content, onConfirm) {
        this.show({
            title,
            content,
            confirmText: '确定',
            onConfirm,
            showCancel: false
        });
    }
};

// Loading 加载
const Loading = {
    overlay: null,
    
    show() {
        if (this.overlay) return;
        
        this.overlay = document.createElement('div');
        this.overlay.className = 'loading-overlay';
        this.overlay.innerHTML = '<div class="loading-spinner"></div>';
        document.body.appendChild(this.overlay);
    },
    
    hide() {
        if (this.overlay) {
            document.body.removeChild(this.overlay);
            this.overlay = null;
        }
    }
};

// 导出到全局
window.Toast = Toast;
window.Modal = Modal;
window.Loading = Loading;
