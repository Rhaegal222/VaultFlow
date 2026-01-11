import { RouteObject } from 'react-router-dom';
import StrategyPage from './presentation/pages/StrategyPage';

export const strategyRoutes: RouteObject[] = [
    {
        path: 'strategy',
        element: <StrategyPage />
    }
];
