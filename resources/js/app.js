import Alpine from 'alpinejs';
import stageTimer from './components/stageTimer';
import writingAutosave from './components/writingAutosave';
import bandCalculator from './components/bandCalculator';

window.Alpine = Alpine;

Alpine.data('stageTimer', stageTimer);
Alpine.data('writingAutosave', writingAutosave);
Alpine.data('bandCalculator', bandCalculator);

Alpine.start();
