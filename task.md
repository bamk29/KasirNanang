# Task: Refactor POS & Fix CDN

- [x] Fix `html5-qrcode` CDN Dependency <!-- id: 5 -->
    - [x] Locate usage of `unpkg.com/html5-qrcode` <!-- id: 6 -->
    - [x] Replace CDN link with local asset (via npm) <!-- id: 7 -->
- [x] Refactor Quantity Modal logic <!-- id: 11 -->
    - [x] Move Quantity Modal from `pos-index` to `cart` component <!-- id: 12 -->
    - [x] Update `pos-index` to dispatch event on product select <!-- id: 13 -->
    - [x] Implement `open-quantity-modal` listener in `cart` <!-- id: 14 -->
    - [x] Ensure focus and keyboard "Enter" work in the new modal <!-- id: 15 -->
    - [x] Verify "Edit Cart Item" opens the same modal <!-- id: 16 -->
- [x] Fix POS Shortcuts & Bugs <!-- id: 18 -->
    - [x] Fix Double Increment Bug (Remove duplicate listeners) <!-- id: 19 -->
    - [x] Enable `+` and `-` shortcuts inside input fields <!-- id: 20 -->
    - [x] Implement `Ctrl+Delete` to reset transaction <!-- id: 21 -->
    - [x] Update `F8` to open Quantity Modal for last cart item <!-- id: 22 -->
- [x] Adjust Cart Button Position (Move "Tunda" & "Pay" higher) <!-- id: 23 -->
- [x] Implement `x-teleport="body"` for Modals to fix Mobile visibility <!-- id: 24 -->
- [x] Implement `x-teleport="body"` for Modals to fix Mobile visibility <!-- id: 24 -->
- [x] Verify POS Workflow (Subscriber vs Non-Subscriber) <!-- id: 17 -->

# Task: POS Navigation & Operations Panel
- [x] Design & Implement "Operations Panel" Modal (F1/Menu Button) <!-- id: 25 -->
    - [x] Home/Dashboard Button <!-- id: 26 -->
    - [x] Hold Transaction List (Recall) <!-- id: 27 -->
    - [x] Transaction History / Reprint <!-- id: 28 -->
    - [x] Close Shift / Cash Drawer <!-- id: 29 -->
- [x] Implement F10 Speed Dial Logic <!-- id: 32 -->
- [x] Add "Home" and "Menu" Icons to Main Header <!-- id: 30 -->
- [x] Implement "Scroll to Top/Active" helper for long product lists <!-- id: 31 -->
- [x] Fix "Multiple Root Elements" Error in POS Index <!-- id: 33 -->
- [x] Refine "Pending List" UX (Arrows, Enter, Del, F1) <!-- id: 34 -->
- [x] **Fix Quantity Modal Workflow** <!-- id: 35 -->
    - [x] Return focus to Product List after "Save" (Enter) <!-- id: 36 -->
    - [x] Ensure navigation resumes from last selected product <!-- id: 37 -->
- [x] **Debug iOS Category Display** <!-- id: 38 -->
    - [x] Investigate Mobile/iOS specific Category UI <!-- id: 39 -->
    - [x] Fix data binding or HTML structure for Category Selector (Added Cache Buster) <!-- id: 40 -->
