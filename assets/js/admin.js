// DOM Elements and Initialization
document.addEventListener('DOMContentLoaded', function() {
    const reindexButton = document.getElementById('askany-reindex-content');
    const connectTest = document.getElementById('askany-ai-connect-test');
    const settingsForm = document.getElementById('askany-settings-form');
    const apiProviderSelect = document.getElementById('askany_api_provider');
    
    function handleProviderChange() {
        const provider = apiProviderSelect.value;
        
        // Fetch the correct API key and URL based on selected provider
        fetch(askanyAdmin.ajaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'askany_get_provider_settings',
                nonce: askanyAdmin.nonce,
                provider: provider
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update form fields with provider-specific settings
                apiKeyInput.value = data.data.api_key || '';
                
                const apiUrlInput = document.getElementById('askany_api_url');
                if (apiUrlInput) {
                    apiUrlInput.value = data.data.api_url || '';
                }
            }
        })
        .catch(error => {
            console.error('Error fetching provider settings:', error);
        });
        
    }

    // Reindex Handler
    
    function setupDeleteButtons() {
        const deleteButtons = document.querySelectorAll('.delete-pdf');
        if (deleteButtons.length === 0) {
            console.log('No PDF delete buttons found on page');
            return;
        }
        
        console.log('Setting up', deleteButtons.length, 'PDF delete buttons');
        
        deleteButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                
                const pdfId = this.getAttribute('data-id');
                const nonce = this.getAttribute('data-nonce');
                
                if (!pdfId) {
                    console.error('Missing PDF ID for delete button');
                    return;
                }
                
                if (!nonce) {
                    console.error('Missing nonce for delete button');
                    return;
                }
                
                console.log('Deleting PDF ID:', pdfId);
                
                if (!confirm(askanyAdmin.i18n.confirmDeletePdf || 'Are you sure you want to delete this PDF? This action cannot be undone.')) {
                    return;
                }
                
                setLoading(this, true);
                
                fetch(askanyAdmin.ajaxUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'askany_delete_pdf',
                        nonce: nonce,
                        pdf_id: pdfId
                    })
                })
                .then(response => {
                    console.log('Delete response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('Delete response data:', data);
                    if (data.success) {
                        showNotice(askanyAdmin.i18n.deletePdfSuccess || 'PDF deleted successfully!', 'success');
                        // Remove the row from the table
                        const row = this.closest('tr');
                        if (row) {
                            row.remove();
                        }
                        // Refresh if table is now empty
                        const rows = document.querySelectorAll('#pdf-files-list tbody tr');
                        if (rows.length === 0) {
                            setTimeout(() => location.reload(), 1000);
                        }
                    } else {
                        showNotice(data.data?.message || askanyAdmin.i18n.deletePdfError || 'Failed to delete PDF.', 'error');
                        setLoading(this, false);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotice(askanyAdmin.i18n.deletePdfError || 'Failed to delete PDF.', 'error');
                    setLoading(this, false);
                });
            });
        });
    }


    // Handle Clear History Button
    function handleClearHistory() {
        if (!confirm(askanyAdmin.i18n.confirmClearHistory || 'Are you sure you want to clear all chat history? This action cannot be undone.')) {
            return;
        }

        setLoading(clearHistoryButton, true);

        fetch(askanyAdmin.ajaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'askany_clear_chat_history',
                nonce: askanyAdmin.nonce
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotice(askanyAdmin.i18n.clearHistorySuccess || 'Chat history cleared successfully!', 'success');
                // Refresh the page after a short delay
                setTimeout(() => location.reload(), 1000);
            } else {
                showNotice(data.data?.message || askanyAdmin.i18n.clearHistoryError || 'Failed to clear chat history.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotice(askanyAdmin.i18n.clearHistoryError || 'Failed to clear chat history.', 'error');
        })
        .finally(() => {
            setLoading(clearHistoryButton, false);
        });
    }
    
    // Utility Functions
    function setLoading(element, loading) {
        if (!element) return;

        if (loading) {
            element.disabled = true;
            element.setAttribute('data-original-text', element.textContent);
            element.textContent = 'Loading...';
        } else {
            element.disabled = false;
            element.textContent = element.getAttribute('data-original-text') || element.textContent;
            element.removeAttribute('data-original-text');
        }
    }

    // Show universal notice
    function showUniversalNotice(message, options = {}) {
        // Default options
        const defaultOptions = {
            type: 'info',
            isAdmin: false,
            isHTML: false,
            duration: options.isAdmin ? 15000 : 3000,
            isDismissible: options.isAdmin
        };
        
        // Merge options
        const settings = {...defaultOptions, ...options};
        
        // Remove existing notices of the same type
        const noticeClass = settings.isAdmin ? 'askany-admin-notice' : 'askany-notice';
        const existingNotices = document.querySelectorAll(`.${noticeClass}`);
        existingNotices.forEach(notice => {
            // For admin notices, only remove non-dismissible ones when creating new ones
            if (!settings.isAdmin || !notice.classList.contains('is-dismissible')) {
                notice.remove();
            }
        });
        
        // Create notice element
        const notice = document.createElement('div');
        notice.className = `notice notice-${settings.type} ${noticeClass}`;
        
        if (settings.isAdmin && settings.isDismissible) {
            notice.classList.add('is-dismissible');
        }
        
        // Add content
        if (settings.isAdmin && settings.isHTML) {
            notice.innerHTML = message;
        } else {
            const paragraph = document.createElement('p');
            paragraph.textContent = message;
            notice.appendChild(paragraph);
        }
        
        // Add dismiss button for admin notices
        if (settings.isAdmin && settings.isDismissible) {
            const dismissButton = document.createElement('button');
            dismissButton.type = 'button';
            dismissButton.className = 'notice-dismiss';
            dismissButton.innerHTML = '<span class="screen-reader-text">Dismiss this notice.</span>';
            dismissButton.addEventListener('click', function() {
                notice.remove();
            });
            notice.appendChild(dismissButton);
        }
        
        // Insert the notice
        if (settings.isAdmin) {
            // Admin notice placement
            if (settingsForm) {
                settingsForm.parentNode.insertBefore(notice, settingsForm);
            } else {
                document.body.appendChild(notice);
            }
        } else {
            // Regular notice placement
            const wrap = document.querySelector('.wrap');
            if (wrap) {
                const title = wrap.querySelector('h1');
                if (title && title.nextSibling) {
                    wrap.insertBefore(notice, title.nextSibling);
                } else {
                    wrap.insertBefore(notice, wrap.firstChild);
                }
            } else {
                document.body.appendChild(notice);
            }
        }
        
        // Auto-dismiss
        if (settings.duration > 0) {
            setTimeout(() => {
                if (document.body.contains(notice)) {
                    if (!settings.isAdmin) {
                        // Fade out effect for regular notices
                        notice.style.transition = 'opacity 0.3s';
                        notice.style.opacity = '0';
                        setTimeout(() => notice.remove(), 300);
                    } else {
                        // Direct removal for admin notices
                        notice.remove();
                    }
                }
            }, settings.duration);
        }
    }

    // Show toast notification
    function showToast(message, options = {}) {
        // Add toast container if it doesn't exist
        let toastContainer = document.getElementById('askany-toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'askany-toast-container';
            document.body.appendChild(toastContainer);
            
            // Add styles for toast container
            const style = document.createElement('style');
            style.textContent = `
                #askany-toast-container {
                    position: fixed;
                    z-index: 9999;
                    pointer-events: none;
                    width: auto;
                    max-width: 100%;
                }
                #askany-toast-container.top-right { top: 20px; right: 20px; }
                #askany-toast-container.top-left { top: 20px; left: 20px; }
                #askany-toast-container.bottom-right { bottom: 20px; right: 20px; }
                #askany-toast-container.bottom-left { bottom: 20px; left: 20px; }
                #askany-toast-container.top-center { top: 20px; left: 50%; transform: translateX(-50%); }
                #askany-toast-container.bottom-center { bottom: 20px; left: 50%; transform: translateX(-50%); }
                
                .askany-toast {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    min-width: 250px;
                    max-width: 350px;
                    margin-bottom: 10px;
                    padding: 12px 15px;
                    border-radius: 4px;
                    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
                    color: #fff;
                    font-size: 14px;
                    pointer-events: auto;
                    opacity: 0;
                    transform: translateY(15px);
                    transition: all 0.3s ease;
                }
                
                .askany-toast.show {
                    opacity: 1;
                    transform: translateY(0);
                }
                
                .askany-toast.toast-info { background-color: #2196F3; }
                .askany-toast.toast-success { background-color: #4CAF50; }
                .askany-toast.toast-warning { background-color: #FF9800; }
                .askany-toast.toast-error { background-color: #F44336; }
                
                .askany-toast-content {
                    flex-grow: 1;
                    margin-right: 10px;
                }
                
                .askany-toast-close {
                    background: transparent;
                    border: none;
                    color: white;
                    font-size: 16px;
                    cursor: pointer;
                    opacity: 0.7;
                    transition: opacity 0.2s;
                }
                
                .askany-toast-close:hover {
                    opacity: 1;
                }
                
                .askany-toast-icon {
                    margin-right: 10px;
                    font-size: 18px;
                }
                
                .askany-admin-toast {
                    font-weight: 500;
                }
            `;
            document.head.appendChild(style);
        }
        
        // Default options
        const defaultOptions = {
            type: 'info',
            isAdmin: false,
            isHTML: false,
            duration: options.isAdmin ? 15000 : 3000,
            position: 'bottom-right',
            isDismissible: true
        };
        
        // Merge options
        const settings = {...defaultOptions, ...options};
        
        // Update toast container position
        toastContainer.className = settings.position;
        
        // Create toast element
        const toast = document.createElement('div');
        toast.className = `askany-toast toast-${settings.type}`;
        if (settings.isAdmin) {
            toast.classList.add('askany-admin-toast');
        }
        
        // Create icon based on type
        const icon = document.createElement('div');
        icon.className = 'askany-toast-icon';
        switch(settings.type) {
            case 'info':
                icon.innerHTML = '&#9432;'; // Info symbol
                break;
            case 'success':
                icon.innerHTML = '&#10004;'; // Checkmark
                break;
            case 'warning':
                icon.innerHTML = '&#9888;'; // Warning symbol
                break;
            case 'error':
                icon.innerHTML = '&#10006;'; // X symbol
                break;
        }
        
        // Create content container
        const content = document.createElement('div');
        content.className = 'askany-toast-content';
        
        // Add message content
        if (settings.isHTML) {
            content.innerHTML = message;
        } else {
            content.textContent = message;
        }
        
        // Create close button if dismissible
        const closeBtn = document.createElement('button');
        closeBtn.className = 'askany-toast-close';
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', function() {
            removeToast(toast);
        });
        
        // Assemble toast
        toast.appendChild(icon);
        toast.appendChild(content);
        if (settings.isDismissible) {
            toast.appendChild(closeBtn);
        }
        
        // Add to container
        toastContainer.appendChild(toast);
        
        // Trigger animation
        setTimeout(() => {
            toast.classList.add('show');
        }, 10);
        
        // Auto-dismiss
        if (settings.duration > 0) {
            setTimeout(() => {
                if (document.body.contains(toast)) {
                    removeToast(toast);
                }
            }, settings.duration);
        }
        
        // Function to handle toast removal with animation
        function removeToast(toast) {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(15px)';
            setTimeout(() => toast.remove(), 300);
        }
        
        // Return the toast element in case we need to reference it
        return toast;
    }

    // Wrapper functions to maintain backward compatibility
    function showNotice(message, type = 'info') {
        return showToast(message, {
            type: type,
            duration: 3000,
            position: 'bottom-right' // top-right, bottom-right
        });
    }

    function showTestNotice(message, type = 'info', isHTML = false) {
        showUniversalNotice(message, {
            type: type,
            isAdmin: true,
            isHTML: isHTML,
            duration: 15000,
            isDismissible: true
        });

    }

    if (floatingWidgetToggle && floatingWidgetOptions) {
        floatingWidgetToggle.addEventListener('change', function() {
            floatingWidgetOptions.style.display = this.checked ? '' : 'none';
        });
    }

    // Handle avatar upload
    const uploadAvatarButton = document.getElementById('upload-avatar-button');
    if (uploadAvatarButton) {
        uploadAvatarButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Check if wp.media is available
            if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
                console.error('WordPress media uploader is not available');
                showNotice(askanyAdmin.i18n.mediaError, 'error');
                return;
            }

            // Create the media frame with localized data
            const frame = wp.media({
                title: askanyAdmin.mediaUploader.title,
                button: askanyAdmin.mediaUploader.button,
                multiple: false,
                library: {
                    type: 'image'
                }
            });

            // When an image is selected, run a callback
            frame.on('select', function() {
                const attachment = frame.state().get('selection').first().toJSON();
                const avatarInput = document.getElementById('askany_assistant_avatar');
                if (avatarInput) {
                    avatarInput.value = attachment.url;
                    
                    // Update preview
                    let previewDiv = document.querySelector('.avatar-preview');
                    if (!previewDiv) {
                        previewDiv = document.createElement('div');
                        previewDiv.className = 'avatar-preview';
                        previewDiv.style.marginTop = '10px';
                        uploadAvatarButton.parentNode.appendChild(previewDiv);
                    }
                    previewDiv.innerHTML = `<img src="${attachment.url}" alt="Assistant Avatar" style="max-width: 50px; max-height: 50px;" />`;
                }
            });

            // Open the modal
            frame.open();
        });
    }

});

