# Putting StudyBuddy online

Two options. **Option A is free** and is the easiest. **Option B runs on Google Cloud**, using the free trial credit.

Whichever you choose, you also have to tell Google the new web address so that "Continue with Google" works there. That's step 3 in both options.

---

## Option A: Free hosting (InfinityFree)

Your site will be at a free address like `https://studybuddy-np.infinityfreeapp.com`.

### 1. Create the hosting account
1. Sign up at **infinityfree.com** and click **Create Account**.
2. Choose a free subdomain, for example `studybuddy-np.infinityfreeapp.com`.
3. Open the account's **Control Panel**.

### 2. Create the database
1. Go to Control Panel → **MySQL Databases** and create a database (for example `studybuddy`).
2. Write down the four values it shows: **MySQL Host** (like `sql123.infinityfree.com`), **Username** (like `if0_12345678`), **Password** (your hosting account password), and the full **Database name** (like `if0_12345678_studybuddy`).
3. Click **phpMyAdmin** next to the database, then **Import**, and import `database/schema.sql`.
   To have sample groups, also import `database/demo_data.sql`.

### 3. Tell Google about the new address
1. Open **console.cloud.google.com** → APIs & Services → **Credentials**, then your OAuth 2.0 Client.
2. Under **Authorized JavaScript origins** add `https://studybuddy-np.infinityfreeapp.com`.
3. Under **Authorized redirect URIs** add `https://studybuddy-np.infinityfreeapp.com/google-callback.php`.
4. Save. Then open **OAuth consent screen** and click **Publish app** so anyone can sign in.
   If you leave it in Testing, add each person's Gmail under *Test users*.

### 4. Fill in config.php
Edit `config.php` (copy it from `config.example.php` if you don't have one):
```php
'db_host' => $env('DB_HOST', 'sql123.infinityfree.com'),
'db_user' => $env('DB_USER', 'if0_12345678'),
'db_pass' => $env('DB_PASS', 'your-hosting-password'),
'db_name' => $env('DB_NAME', 'if0_12345678_studybuddy'),
'google_redirect_uri' => $env('GOOGLE_REDIRECT_URI', 'https://studybuddy-np.infinityfreeapp.com/google-callback.php'),
```
Keep your Google Client ID and Secret as they are.

### 5. Upload the files
1. Control Panel → **Online File Manager**, then open the **htdocs** folder and delete the default `index2.html`.
2. Upload **everything** in this project folder, including `vendor/`, `config.php` and `uploads/`.
   The file manager can upload a zip and extract it. FileZilla works too, with the FTP details from the Control Panel.

### 6. Turn on HTTPS
Control Panel → **SSL Certificates** → request a free certificate for your subdomain and install it.
Google sign-in only works over **https://**.

### 7. Open it
Visit `https://studybuddy-np.infinityfreeapp.com`, then click **Continue with Google**.

**Limits on free hosting:** free hosts block outgoing email, so the verification and password-reset emails won't send. Google sign-in, groups, chat, files and video calls all still work. If sign-in shows a connection error, the host is blocking the call to Google; use Option B instead.

---

## Option B: Google Cloud (Cloud Run + Cloud SQL)

Your site will be at an address like `https://studybuddy-xxxxx.asia-south1.run.app`.

New Google Cloud accounts get **$300 of free credit for 90 days**. Adding a card is required. After the credit runs out, the database costs about **US$10 a month**, so delete the project when you no longer need it.

All commands below run in **Cloud Shell**: the `>_` button at the top of console.cloud.google.com.

### 1. Set up the project
```bash
gcloud config set project YOUR_PROJECT_ID
gcloud services enable run.googleapis.com sqladmin.googleapis.com cloudbuild.googleapis.com artifactregistry.googleapis.com
```

### 2. Create the database
```bash
gcloud sql instances create studybuddy-db --database-version=MYSQL_8_0 \
  --edition=enterprise --tier=db-f1-micro --region=asia-south1
gcloud sql databases create login --instance=studybuddy-db
gcloud sql users create studybuddy --instance=studybuddy-db --password=CHOOSE_A_STRONG_PASSWORD

git clone https://github.com/monalishapokharel/studybuddy.git && cd studybuddy
gcloud sql connect studybuddy-db --user=studybuddy --database=login < database/schema.sql
gcloud sql connect studybuddy-db --user=studybuddy --database=login < database/demo_data.sql   # optional
```

### 3. Deploy the app
```bash
CONN=$(gcloud sql instances describe studybuddy-db --format='value(connectionName)')

gcloud run deploy studybuddy --source . --region=asia-south1 --allow-unauthenticated \
  --max-instances=1 --add-cloudsql-instances=$CONN \
  --set-env-vars="DB_SOCKET=/cloudsql/$CONN,DB_USER=studybuddy,DB_PASS=CHOOSE_A_STRONG_PASSWORD,DB_NAME=login,GOOGLE_CLIENT_ID=your-client-id,GOOGLE_CLIENT_SECRET=your-client-secret"
```
At the end it prints a **Service URL**. Set the redirect address to that URL:
```bash
gcloud run services update studybuddy --region=asia-south1 \
  --update-env-vars="GOOGLE_REDIRECT_URI=https://YOUR-SERVICE-URL/google-callback.php"
```

### 4. Tell Google about the new address
Do the same as Option A, step 3, using your `run.app` address.

### 5. Open it
Visit the Service URL and sign in with Google.

**Limits on Cloud Run:** uploaded chat files are stored inside the running container, so they disappear when Cloud Run restarts it. Messages, groups and users are safe in Cloud SQL. To keep files permanently, store them in a Cloud Storage bucket instead (a later improvement).
