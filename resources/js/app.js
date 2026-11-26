import 'bootstrap';
import { setupPos } from './pos';
import { setupPurchaseForm } from './purchase-form';

document.addEventListener('DOMContentLoaded', () => {
    setupPurchaseForm();
    setupPos();
});
