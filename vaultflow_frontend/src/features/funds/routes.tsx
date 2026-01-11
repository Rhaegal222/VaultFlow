import { RouteObject } from 'react-router-dom';
import FundsPage from './presentation/pages/FundsPage';

export const fundsRoutes: RouteObject[] = [
    {
        path: 'funds',
        element: <FundsPage />
    }
];
