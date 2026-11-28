import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import App from './components/App';
import '../css/app.css';

const container = document.getElementById('app');

if (!container) {
    throw new Error('The React application mount element was not found.');
}

createRoot(container).render(
    <StrictMode>
        <App />
    </StrictMode>,
);
