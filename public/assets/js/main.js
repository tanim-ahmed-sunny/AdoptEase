// Minimal interactivity: dismissible alerts, client-side filter helpers
document.addEventListener('DOMContentLoaded', () => {
	const alertList = document.querySelectorAll('.alert-dismissible .btn-close');
	alertList.forEach(btn => btn.addEventListener('click', () => btn.closest('.alert').remove()));
});


