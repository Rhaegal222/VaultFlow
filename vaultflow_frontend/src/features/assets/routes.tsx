import { RouteObject } from 'react-router-dom';
import AssetsPage from './presentation/pages/AssetsPage';

export const assetsRoutes: RouteObject[] = [
    {
        path: 'assets',
        element: <AssetsPage />
    }
];
