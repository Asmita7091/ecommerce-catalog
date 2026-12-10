/**
 * Wishlist E-Commerce — Admin Panel Core Interactivity
 */

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // 1. SIDEBAR TOGGLE ON MOBILE / TABLET
  const sidebarToggle = document.getElementById('admin-sidebar-toggle');
  const sidebarBackdrop = document.getElementById('admin-sidebar-backdrop');

  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function () {
      document.body.classList.toggle('admin-sidebar-open');
    });
  }

  if (sidebarBackdrop) {
    sidebarBackdrop.addEventListener('click', function () {
      document.body.classList.remove('admin-sidebar-open');
    });
  }

  // 2. PROFILE DROPDOWN
  const profileTrigger = document.getElementById('admin-profile-trigger');
  const profileMenu = document.getElementById('admin-profile-menu');

  if (profileTrigger && profileMenu) {
    profileTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      profileMenu.classList.toggle('show');
    });

    document.addEventListener('click', function () {
      profileMenu.classList.remove('show');
    });
  }

  // 3. IMAGE PREVIEW FOR FILE INPUTS
  const imageInputs = document.querySelectorAll('.admin-image-input');
  imageInputs.forEach(input => {
    input.addEventListener('change', function () {
      const targetId = this.getAttribute('data-preview-target');
      const previewBox = document.getElementById(targetId);
      if (!previewBox) return;

      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (e) {
          previewBox.innerHTML = `<img src="${e.target.result}" alt="Selected Image Preview" style="width:100%; height:100%; object-fit:contain;">`;
        };
        reader.readAsDataURL(file);
      }
    });
  });

  // 4. CONFIRMATION ON DESTRUCTIVE ACTIONS
  const confirmForms = document.querySelectorAll('.confirm-delete-form');
  confirmForms.forEach(form => {
    form.addEventListener('submit', function (e) {
      const itemName = this.getAttribute('data-item-name') || 'this item';
      const confirmed = window.confirm(`Are you sure you want to permanently delete ${itemName}? This action cannot be undone.`);
      if (!confirmed) {
        e.preventDefault();
      }
    });
  });

  // 5. TOAST NOTIFICATIONS HELPER
  window.showAdminToast = function (message, type = 'success') {
    const container = document.getElementById('admin-toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `admin-toast toast-${type}`;
    toast.style.cssText = `
      background: ${type === 'error' ? '#EF4444' : (type === 'warning' ? '#F59E0B' : '#10B981')};
      color: #FFFFFF;
      padding: 0.75rem 1.25rem;
      border-radius: 8px;
      font-size: 0.85rem;
      font-weight: 600;
      box-shadow: 0 8px 20px rgba(0,0,0,0.18);
      margin-top: 0.5rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      transition: all 0.3s ease;
    `;
    const icon = type === 'error' ? 'fa-circle-xmark' : (type === 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-check');
    toast.innerHTML = `<i class="fa-solid ${icon}"></i> <span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(-10px)';
      setTimeout(() => toast.remove(), 300);
    }, 4000);
  };
});
