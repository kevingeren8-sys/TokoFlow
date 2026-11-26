import 'bootstrap';
import { setupPos } from './pos';
import { setupPurchaseForm } from './purchase-form';
import { setupStockAdjustmentForm, setupStockOutForm } from './stock-forms';

document.addEventListener('DOMContentLoaded', () => {
    setupPurchaseForm();
    setupStockOutForm();
    setupStockAdjustmentForm();
    setupPos();
});
