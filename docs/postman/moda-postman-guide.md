# Moda Postman Testing Guide

## Files
- `moda-postman-collection.json`
- `moda-postman-environment.json`

## Import into Postman
1. Open Postman.
2. Import the collection JSON.
3. Import the environment JSON.
4. Select the **Moda Mini Module Local** environment.

## Recommended authentication method for local WordPress
Use **WordPress Application Passwords** with Basic Auth.

### Admin test account
1. In WordPress admin, go to **Users -> Profile** for your administrator.
2. In **Application Passwords**, create a new one named `Postman Admin`.
3. Copy the generated password immediately.
4. Put these values into the Postman environment:
   - `admin_username`
   - `admin_app_password`

### Normal user test account
1. Create a second user, for example **Subscriber** or **Editor**.
2. Open that user's profile.
3. Create another application password named `Postman User`.
4. Put these values into:
   - `user_username`
   - `user_app_password`

## Guest tests
Guest requests use **no auth**. Just run the requests inside:
- `03 Guest negative tests`

Expected result:
- write endpoints should return **401**

## Non-admin user tests
Run the requests inside:
- `04 Non-admin negative tests`

Expected result:
- write endpoints should return **403**

## Admin tests
Run the requests inside:
- `02 Admin write endpoints`

Recommended order:
1. Create stylist
2. Update stylist
3. Attach celebrity by name
4. Add rep
5. Get stylist detail after writes
6. Delete rep
7. Detach celebrity

The collection automatically stores:
- `stylist_id`
- `celebrity_id`
- `rep_id`

from earlier responses and reuses them in later requests.

## Public tests
Run the requests inside:
- `01 Public read endpoints`

Expected result:
- public GET endpoints should return **200**

## Notes
- `base_url` should point to your local site, for example `http://bbe-marketing`
- If an ID variable points to a non-existing record, the request may return **404**
- If Application Passwords are disabled by another plugin or configuration, enable them or use a different authentication method
