import './bootstrap';
import Alpine from 'alpinejs';
import L from 'leaflet';
import QRCode from 'qrcode';
import 'leaflet/dist/leaflet.css';

window.L = L;
window.QRCode = QRCode;
window.Alpine = Alpine;

Alpine.start();
