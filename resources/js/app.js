import './bootstrap';

import Alpine from 'alpinejs';
import auctionPanel from './auction';

window.Alpine = Alpine;

Alpine.data('auctionPanel', auctionPanel);

Alpine.start();
