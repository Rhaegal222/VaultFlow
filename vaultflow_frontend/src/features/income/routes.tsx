import { RouteObject } from 'react-router-dom';
import IncomePage from './presentation/pages/Income';

export const incomeRoutes: RouteObject[] = [
    {
        path: 'income',
        element: <IncomePage />
    }
];
