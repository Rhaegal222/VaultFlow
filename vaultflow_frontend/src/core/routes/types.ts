import { RouteObject } from 'react-router-dom';

export interface AppFeatureRoutes {
    public?: RouteObject[]; // Routes accessible without login (e.g., Landing, Auth)
    protected?: RouteObject[]; // Routes requiring session (e.g., App Features)
}
