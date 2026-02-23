import './bootstrap';
import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './components/App';

const el = document.getElementById('app');
if (el) {
    createRoot(el).render(<App />);
}

