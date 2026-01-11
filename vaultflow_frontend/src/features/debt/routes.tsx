import { RouteObject } from 'react-router-dom';
import DebtPage from './presentation/pages/DebtPage';

export const debtRoutes: RouteObject[] = [
    {
        path: 'debt',
        element: <DebtPage />
    }
];
