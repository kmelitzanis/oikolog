import '../css/app.css';
import './bootstrap';
import './ui';
import './no-zoom';
import './barcode-scanner';

import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

// After Alpine, so x-model is already bound to the inputs it replaces.
import './date-inputs';

import './charts';
import './pages/bills';
import './pages/bill-form';
import './pages/shopping-lists';
import './pages/shopping-list';
import './pages/file-previews';
import './pages/recipe-form';
import './pages/recipes';
import './pages/editable-amount';
import './pages/obd-scanner';

