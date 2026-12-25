import Alpine from 'alpinejs';
import stageTimer from './components/stageTimer';
import writingAutosave from './components/writingAutosave';
import bandCalculator from './components/bandCalculator';
import dualModeScore from './components/dualModeScore';
import sqliteRestore from './components/sqliteRestore';
import toastStore from './components/toastStore';
import confirmModalStore from './components/confirmModalStore';

window.Alpine = Alpine;

Alpine.store('toasts', toastStore());
Alpine.store('confirmModal', confirmModalStore());

Alpine.data('stageTimer', stageTimer);
Alpine.data('writingAutosave', writingAutosave);
Alpine.data('bandCalculator', bandCalculator);
Alpine.data('dualModeScore', dualModeScore);
Alpine.data('sqliteRestore', sqliteRestore);

Alpine.start();
