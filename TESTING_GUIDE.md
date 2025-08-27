# 🎯 Enhanced Building Permit System - Testing Guide

## 🚀 Quick Access
**System URL:** http://localhost:8080

## 👥 Sample User Accounts Created

### 🔧 Specialized Reviewers
| Role | Email | Password | Specialization |
|------|-------|----------|----------------|
| **Architect** | architect@lagonoy.gov.ph | architect123 | Residential and Commercial Architecture |
| **Civil Engineer** | civil@lagonoy.gov.ph | civil123 | Structural and Civil Engineering |
| **Electrical Engineer** | electrical@lagonoy.gov.ph | electrical123 | Electrical Systems and Power Distribution |
| **Plumbing Engineer** | plumbing@lagonoy.gov.ph | plumbing123 | Plumbing and Sanitation Systems |
| **Fire Safety Officer** | firesafety@lagonoy.gov.ph | fire123 | Fire Protection and Safety Systems |
| **Zoning Officer** | zoning@lagonoy.gov.ph | zoning123 | Land Use Planning and Zoning Compliance |
| **BFP Officer** | bfp@lagonoy.gov.ph | bfp123 | Bureau of Fire Protection Clearance |

### 📝 Test Applicant
| Role | Email | Password |
|------|-------|----------|
| **Applicant** | applicant@test.com | applicant123 |

---

## 🔍 Testing Scenarios

### 1. 👤 **Admin Features Testing**
**Login with your existing admin account**

#### A. Plan Type Management
1. Navigate to **Admin → Plan Types**
2. **What you'll see:**
   - Pre-configured 8 plan types (Zoning, Architectural, Civil, etc.)
   - Sequential ordering system
   - Assigned reviewer roles for each plan type
   - Turnaround time controls

#### B. Enhanced Review Dashboard
1. Navigate to **Admin → Reviews**
2. **What you'll see:**
   - Application review progress tracking
   - "Initialize Reviews" buttons for new applications
   - Review progress bars showing completion status
   - Overdue review notifications

---

### 2. 🏗️ **Specialized Reviewer Experience**
**Login as any of the reviewer accounts above**

#### Example: Login as Architect (architect@lagonoy.gov.ph / architect123)
1. **What you'll see immediately:**
   - Role-specific dashboard showing only architectural reviews
   - "My Assigned Reviews" section
   - Due date tracking with overdue warnings

#### Testing Review Process:
1. If no reviews are assigned, ask admin to initialize reviews for an application
2. When reviews are assigned, you'll see:
   - **"Start Review"** button for pending reviews
   - **"Continue Review"** for in-progress reviews
   - **Review Detail** interface with compliance feedback forms

---

### 3. 📝 **Enhanced Applicant Interface**
**Login as: applicant@test.com / applicant123**

#### Step-by-Step Application Process:
1. Navigate to **Dashboard → New Application**
2. **What you'll see:**
   - **Step 1:** Project Details form with clear sections
   - **Step 2:** Document upload with specific requirements
   - **Step 3:** Review and submit interface
   - Progress indicator showing current step

---

### 4. 🔧 **Detailed Review Testing**

#### Creating a Test Application Flow:
1. **As Applicant:** Submit a new application through the 3-step process
2. **As Admin:** 
   - Go to Reviews → Find the new application
   - Click "Initialize Reviews" 
   - System automatically assigns reviewers based on plan types
3. **As Specialized Reviewer:**
   - Login and see your assigned review
   - Click "Start Review" → "Continue Review"
   - **Test the detailed feedback system:**
     - Add compliance feedback with specific issues
     - Reference building codes (PD 1096)
     - Set severity levels (Critical, Major, Minor)
     - Provide specific action requirements

---

## ✨ **Key Features to Observe**

### 🎯 **Sequential Workflow**
- Reviewers can only start their review after previous ones are complete
- System enforces the proper sequence: Zoning → Architectural → Civil → Electrical → etc.

### 📋 **Detailed Feedback System**
Instead of generic "for updating" messages, you'll see:
- **Specific compliance categories** (Structural Integrity, Fire Safety, etc.)
- **Building code references** (PD 1096 sections)
- **Severity classification** (Critical, Major, Minor)
- **Clear action requirements** for applicants

### ⏱️ **Turnaround Time Controls**
- Each review has specific due dates
- Overdue reviews are flagged in red
- Automatic workload balancing for reviewer assignment

### 🔄 **Role-Based Interfaces**
- **Admin:** Sees everything, can manage system
- **Specialized Reviewers:** See only their expertise area
- **Applicants:** Guided step-by-step interface

---

## 🧪 **Complete Test Scenario**

### Full Workflow Test:
1. **Applicant submits application** (applicant@test.com)
2. **Admin initializes reviews** (your admin account)
3. **Zoning Officer reviews first** (zoning@lagonoy.gov.ph)
4. **Architect reviews second** (architect@lagonoy.gov.ph)
5. **Civil Engineer reviews third** (civil@lagonoy.gov.ph)
6. **Continue with other specialists...**

### Each reviewer can:
- ✅ **Approve** with compliance checklist
- ❌ **Reject** with detailed feedback
- 🔄 **Require Revision** with specific issues listed

---

## 🎉 **What's Different from Before**

### ❌ **Old System:**
- Generic "for review" status
- No specialized routing
- Simple approval/rejection
- Basic user roles

### ✅ **New Enhanced System:**
- **Specialized plan routing** to licensed professionals
- **Detailed compliance feedback** with code references
- **Sequential workflow** enforcement
- **Turnaround time** tracking and controls
- **Step-by-step applicant** interface
- **BFP integration** for fire safety
- **Enhanced admin** management tools

---

**🎯 Start testing by clicking the preview button and logging in with any of the accounts above!**