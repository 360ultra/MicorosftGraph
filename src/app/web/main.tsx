import React from 'react';
import ReactDOM from 'react-dom/client';
import { createBrowserRouter, RouterProvider, Navigate } from 'react-router-dom';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import { MainLayout } from './MainLayout';
import { NewDashboard } from './NewDashboard';
import { GraphAccountsPage } from './GraphAccountsPage';
import { AutoConnectProvider } from './AutoConnectContext';
import { ProjectsPage } from './ProjectsPage';
import { OperationsPage } from './OperationsPage';
import { FailedJobsPage } from './FailedJobsPage';
import { JobsPage } from './JobsPage';
import { NetworkHubPage } from './NetworkHubPage';
import { EmailListsPage } from './EmailListsPage';
import { PasswordCampaignsPage } from './PasswordCampaignsPage';
import { SettingsPage } from './SettingsPage';
import '../../index.css';

const router = createBrowserRouter([
  {
    path: '/',
    element: <MainLayout />,
    children: [
      {
        path: '/',
        element: <NewDashboard />,
      },
      {
        path: '/accounts',
        element: <GraphAccountsPage />,
      },
      {
        path: '/jobs',
        element: <JobsPage />,
      },
      {
        path: '/networks',
        element: <NetworkHubPage />,
      },
      {
        path: '/offers',
        element: <Navigate to="/networks?tab=offers" replace />,
      },
      {
        path: '/leads',
        element: <Navigate to="/networks" replace />,
      },
      {
        path: '/email-lists',
        element: <EmailListsPage />,
      },
      {
        path: '/campaigns',
        element: <PasswordCampaignsPage />,
      },
      {
        path: '/settings',
        element: <SettingsPage />,
      },
      {
        path: '/suppression',
        element: <Navigate to="/networks" replace />,
      },
      {
        path: '/offer-settings',
        element: <Navigate to="/networks" replace />,
      },
      {
        path: '/offer-logs',
        element: <Navigate to="/networks" replace />,
      },
      {
        path: '/projects',
        element: <ProjectsPage />,
      },
      {
        path: '/operations',
        element: <OperationsPage />,
      },
      {
        path: '/failed-jobs',
        element: <FailedJobsPage />,
      },
      {
        path: '/metrics',
        element: (
          <div className="p-12 text-center bg-white rounded-3xl border-2 border-dashed border-slate-200">
            <h2 className="text-2xl font-black text-slate-900 mb-2">Prometheus Integration</h2>
            <p className="text-slate-500 mb-6">Metrics are exported to the /metrics endpoint for scraping.</p>
            <a 
              href="/metrics" 
              target="_blank" 
              className="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition-all shadow-lg shadow-blue-600/30"
            >
              View Raw Metrics ↗
            </a>
          </div>
        ),
      },
    ],
  },
]);

ReactDOM.createRoot(document.getElementById('root')!).render(
  <React.StrictMode>
    <AutoConnectProvider>
      <RouterProvider router={router} />
    </AutoConnectProvider>
  </React.StrictMode>
);
