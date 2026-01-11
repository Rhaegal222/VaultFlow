import { RouteObject } from 'react-router-dom';
import BudgetPage from './presentation/pages/BudgetPage';

export const budgetRoutes: RouteObject[] = [
    {
        path: 'budget',
        element: <BudgetPage />
    }
];
