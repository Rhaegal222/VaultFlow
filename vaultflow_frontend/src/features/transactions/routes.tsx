import { RouteObject } from 'react-router-dom';
import TransactionsPage from './presentation/pages/Transactions';

export const transactionsRoutes: RouteObject[] = [
    {
        path: 'transactions',
        element: <TransactionsPage />
    }
];
