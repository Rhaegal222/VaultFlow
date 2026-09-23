import { RouteObject } from 'react-router-dom';
import PayslipsPage from './presentation/pages/PayslipsPage';

export const payslipsRoutes: RouteObject[] = [
    {
        path: 'payslips',
        element: <PayslipsPage />
    }
];
