/**
 * Portal Pendaftaran Online — Client-side UX Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Toggle Sidebar Admin di Mobile
  const sidebarToggle = document.getElementById('sidebarToggle');
  const adminSidebar = document.getElementById('adminSidebar');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');

  if (sidebarToggle && adminSidebar) {
    const closeSidebar = () => {
      adminSidebar.classList.remove('show');
      if (sidebarBackdrop) sidebarBackdrop.classList.remove('show');
    };

    sidebarToggle.addEventListener('click', () => {
      adminSidebar.classList.toggle('show');
      if (sidebarBackdrop) sidebarBackdrop.classList.toggle('show');
    });

    if (sidebarBackdrop) {
      sidebarBackdrop.addEventListener('click', closeSidebar);
    }
  }

  // 2. Multi-step Formulir Pendaftaran
  const wizardContainer = document.getElementById('registrationWizard');
  if (wizardContainer) {
    const stepButtons = wizardContainer.querySelectorAll('.wizard-step-btn');
    const stepPanes = wizardContainer.querySelectorAll('.wizard-pane');
    const nextButtons = wizardContainer.querySelectorAll('[data-wizard-next]');
    const prevButtons = wizardContainer.querySelectorAll('[data-wizard-prev]');
    const activeStepInput = document.getElementById('activeStepInput');

    let currentStep = parseInt(wizardContainer.dataset.initialStep || '1', 10);
    if (isNaN(currentStep) || currentStep < 1 || currentStep > stepPanes.length) {
      currentStep = 1;
    }

    const showStep = (stepNumber) => {
      currentStep = stepNumber;
      if (activeStepInput) {
        activeStepInput.value = String(stepNumber);
      }

      stepPanes.forEach((pane) => {
        const paneStep = parseInt(pane.dataset.step || '0', 10);
        pane.classList.toggle('d-none', paneStep !== stepNumber);
      });

      stepButtons.forEach((btn) => {
        const btnStep = parseInt(btn.dataset.step || '0', 10);
        btn.classList.toggle('active', btnStep === stepNumber);
      });

      window.scrollTo({ top: wizardContainer.offsetTop - 90, behavior: 'smooth' });
    };

    const validateCurrentPane = (stepNumber) => {
      const pane = wizardContainer.querySelector(`.wizard-pane[data-step="${stepNumber}"]`);
      if (!pane) return true;
      const fields = pane.querySelectorAll('input, select, textarea');
      for (const field of fields) {
        if (!field.checkValidity()) {
          field.reportValidity();
          return false;
        }
      }
      return true;
    };

    stepButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = parseInt(btn.dataset.step || '1', 10);
        showStep(target);
      });
    });

    nextButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        if (validateCurrentPane(currentStep) && currentStep < stepPanes.length) {
          showStep(currentStep + 1);
        }
      });
    });

    prevButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        if (currentStep > 1) {
          showStep(currentStep - 1);
        }
      });
    });

    showStep(currentStep);
  }

  // 3. Validasi ukuran file di sisi klien (UX cepat sebelum upload)
  document.querySelectorAll('input[type="file"][data-max-size]').forEach((input) => {
    input.addEventListener('change', () => {
      const maxSize = parseInt(input.dataset.maxSize || '2097152', 10);
      const file = input.files && input.files[0];
      if (file && file.size > maxSize) {
        alert('Ukuran file "' + file.name + '" melebihi batas maksimal 2 MB.');
        input.value = '';
      }
    });
  });

  // 4. Konfirmasi submit final / hapus data
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (ev) => {
      const msg = el.dataset.confirm || 'Apakah Anda yakin melanjutkan tindakan ini?';
      if (!window.confirm(msg)) {
        ev.preventDefault();
      }
    });
  });

  // 5. Toggle visibilitas password
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.dataset.togglePassword;
      const input = document.getElementById(targetId);
      if (!input) return;
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      const icon = btn.querySelector('i');
      if (icon) {
        icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
      }
    });
  });
});
