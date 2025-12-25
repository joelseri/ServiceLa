/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import './styles/app.css';
import './styles/admin.scss';
import './styles/admin-theme.scss';

// Import Bootstrap
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';

// Auto-dismiss flash messages after 15 seconds
document.addEventListener('DOMContentLoaded', function() {
	const alerts = document.querySelectorAll('.alert');
	alerts.forEach(function(alert) {
		setTimeout(function() {
			alert.style.transition = 'opacity 0.5s ease-out';
			alert.style.opacity = '0';
			setTimeout(function() {
				alert.remove();
			}, 500);
		}, 5000); // 5 secondes
	});
});
