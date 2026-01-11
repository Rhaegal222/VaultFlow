import { RouteObject } from 'react-router-dom';
import TaxPage from './presentation/pages/TaxPage';

export const taxRoutes: RouteObject[] = [
    {
        path: 'tax',
        element: <TaxPage />
    }
];
