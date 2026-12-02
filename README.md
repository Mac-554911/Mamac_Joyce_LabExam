A PHP login and registration system based on my Figma design.

# RUN
1. Copy the `icezer-ops` folder into `htdocs` (XAMPP).
2. Start Apache.
3. Open `http://localhost/icezer-ops/`.


# Validation
- All required fields must be filled in.
- Names: letters only, 2–50 characters.
- Contact number: PH mobile format (09XXXXXXXXX).
- Email: valid format and not already used.
- Username: 3–20 characters (letters, numbers, underscore) and not already taken.
- Password: at least 8 characters with uppercase, lowercase, number and special character.
- Confirm password must match.
- Login shows an error if the username or password is wrong.

Success messages appear after signing up, signing in, and signing out.

# Security
- Passwords are hashed with `password_hash()`.
- Prepared statements (PDO) to prevent SQL injection.
- Output is escaped to prevent XSS.
- CSRF token on every form.