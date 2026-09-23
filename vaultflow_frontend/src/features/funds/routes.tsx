import { RouteObject } from 'react-router-dom';
import FundsPage from './presentation/pages/FundsPage';
import GoalDetailPage from './presentation/pages/GoalDetailPage';

export const fundsRoutes: RouteObject[] = [
    {
        path: 'funds',
        element: <FundsPage />
    },
    {
        path: 'funds/goals/:goalId',
        element: <GoalDetailPage />
    }
];
