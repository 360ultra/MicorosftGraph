# Production Deployment

To deploy this application for production, follow these steps:

1.  **Set Environment Variables**:
    Create a `.env` file in the root of the project and add the following variables:

    ```
    NODE_ENV=production
    API_KEY=your-secret-api-key

    # Base64 encode your service account JSON and add it here
    FIREBASE_SERVICE_ACCOUNT_YOUR_PROJECT_ID_1=...
    FIREBASE_SERVICE_ACCOUNT_YOUR_PROJECT_ID_2=...
    ```

2.  **Build the Application**:
    Run the build script to compile the frontend and backend:

    ```bash
    npm run build
    ```

3.  **Start the Server**:
    Start the server in production mode:

    ```bash
    npm start
    ```

4.  **Use a Process Manager**:
    For a more robust production setup, use a process manager like `pm2` to run the application:

    ```bash
    npm install -g pm2
    pm2 start dist/index.js --name firebase-manager
    ```
