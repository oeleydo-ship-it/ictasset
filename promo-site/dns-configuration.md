# DNS Configuration for ICT Asset Domain
# =====================================

# TXT Record for Domain Verification and SEO
# ----------------------------------------
# Add this TXT record to your DNS provider for ictasset.com

# DNS Provider Entry Points:
# -------------------------

# 1. GoDaddy
# ----------
# - Login to GoDaddy account
# - Go to "DNS Management" for ictasset.com
# - Click "Add" under "TXT" records
# - Enter: @ (or leave blank for root domain)
# - Enter the TXT value below
# - TTL: 1 hour (3600 seconds)

# 2. Cloudflare
# ------------
# - Login to Cloudflare dashboard
# - Select ictasset.com domain
# - Go to "DNS" section
# - Click "Add record"
# - Type: TXT
# - Name: @ (or your domain name)
# - Content: Enter the TXT value below
# - TTL: Auto

# 3. Namecheap
# ------------
# - Login to Namecheap account
# - Go to "Domain List" -> ictasset.com -> "Manage"
# - Scroll to "Advanced DNS" section
# - Click "Add New Record"
# - Type: TXT Record
# - Host: @
# - Value: Enter the TXT value below
# - TTL: 1 hour

# 4. Google Domains
# ----------------
# - Login to Google Domains
# - Select ictasset.com
# - Click "DNS" -> "Custom records"
# - Add TXT record
# - Host: @
# - Value: Enter the TXT value below
# - TTL: 1 hour

# 5. Bluehost
# -----------
# - Login to Bluehost cPanel
# - Go to "Zone Editor" for ictasset.com
# - Click "Add TXT Record"
# - Domain: Select ictasset.com
# - Name: Leave blank for root domain
# - TXT Record: Enter the TXT value below

# TXT Record Content to Add:
# --------------------------

# Google Search Console Verification (if needed)
# "google-site-verification=YOUR_VERIFICATION_CODE_HERE"

# General Site Verification
# "v=spf1 include:_spf.google.com ~all"

# Security and Email Configuration
# "v=DMARC1; p=quarantine; rua=mailto:dmarc@ictasset.com"

# Additional SEO TXT Records
# "ictasset-verification=ICT_ASSET_SITE_VERIFICATION_2026"

# =====================================
# INSTRUCTIONS FOR EACH DNS PROVIDER:
# =====================================

# FOR GODADDY:
# 1. Go to: https://godaddy.com/domains
# 2. Click "DNS" next to ictasset.com
# 3. Scroll to "Records" section
# 4. Click "Add" under "TXT" 
# 5. Type: @
# 6. Points to: [Copy one of the TXT values above]
# 7. TTL: 1 hour
# 8. Click "Save"

# FOR CLOUDFLARE:
# 1. Go to: https://dash.cloudflare.com
# 2. Select ictasset.com
# 3. Click "DNS" in left menu
# 4. Click "Add record"
# 5. Type: TXT
# 6. Name: @
# 7. Content: [Copy one of the TXT values above]
# 8. TTL: Auto
# 9. Click "Save"

# FOR NAMECHEAP:
# 1. Go to: https://www.namecheap.com/
# 2. Login -> Domain List -> ictasset.com
# 3. Click "Manage"
# 4. Scroll to "Advanced DNS"
# 5. Click "Add New Record"
# 6. Type: TXT Record
# 7. Host: @
# 8. Value: [Copy one of the TXT values above]
# 9. TTL: 1 hour
# 10. Click "Add Record"

# =====================================
# VERIFICATION STEPS:
# =====================================

# After adding TXT records:
# 1. Wait 15-30 minutes for DNS propagation
# 2. Use online tools to verify:
#    - https://www.whatsmydns.net/
#    - https://dnschecker.org/
#    - https://www.nslookup.io/
# 3. Search for "TXT" records for ictasset.com
# 4. Confirm your new TXT records appear

# =====================================
# IMPORTANT NOTES:
# =====================================

# - DNS changes can take 24-48 hours to fully propagate
# - Only add TXT records you actually need
# - Replace placeholder codes with actual verification codes
# - Test each TXT record after adding
# - Keep backup of your existing DNS records before making changes

# =====================================
# COMMON TXT RECORD PURPOSES:
# =====================================

# 1. Site Verification (Google, Bing, etc.)
# 2. SPF (Sender Policy Framework) for email
# 3. DMARC for email authentication  
# 4. DKIM for email signing
# 5. Custom verification codes
# 6. Security certificates

# =====================================
# CONTACT SUPPORT:
# =====================================

# If you need help with DNS configuration:
# - Contact your DNS provider's support team
# - Provide them with the TXT record content
# - Reference this configuration guide
