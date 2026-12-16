import Alpine from 'alpinejs';
import { createExperimentWorkspace } from './modul1/experimentWorkspace';

window.Alpine = Alpine;
window.sciplayExperimentWorkspace = createExperimentWorkspace;

Alpine.start();
