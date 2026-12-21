# Jimin Paper

[正式安裝與更新 ZIP](https://github.com/jimmy-is-me/Jimin-Paper/releases/latest/download/jimin-paper.zip)

WordPress 6.2+、PHP 7.4+。升級前備份客製檔案及資料庫，使用正式 ZIP 取代同名版本，保留 jimin-paper 資料夾。GitHub 原始碼 ZIP 可辨識主題，但資料夾名稱不同，不供覆蓋升級。啟用中的正式主題會檢查 GitHub Release。

## 2.5.0 設定方式

- WordPress 左側控制台下方的 **Jimin Paper** 為獨立設定入口；舊設定網址會轉至新入口。
- 首次啟用時可開啟三步驟設定精靈，也可以跳過。已啟用主題的版本升級不會強制執行精靈。
- 全站外觀提供六種配色風格、字型、深淺色、色彩、圓角、列表寬度與文章字級／寬度設定。讀者自行選擇的深淺色、字級及寬度偏好優先。內建 Blog Experience 原有獨立外觀設定仍保留；選擇明確的全站字型時會套用至該模組。
- 文章時間軸由側欄進入，按月份呈現公開、無密碼的文章，每頁 20 篇；可在全站外觀關閉。
- 透過「頁尾選單」分頁進入 WordPress 選單，指定至頁尾選單位置即可。Powered by Wumetax 固定顯示且不受舊設定影響。

## 使用

控制台下方的 Jimin Paper 可選裝 Toolbox，授權只交由外掛管理。舊獨立版 WU Blog Experience 先停用，再啟用內建版。保留 wube_options。啟用閱讀歷史後在同一裝置續讀。文章自訂欄位 paper_series 填相同名稱即可組成依日期排序的系列。照片燈箱適用無連結的一般 figure，保留 WordPress 原生燈箱。朗讀依裝置語音而定。

## 通用網站預設（2.4.3）

主題不含預設聯盟推廣、廣告帳號或個人作者資料。未設定側欄小工具時不顯示推廣區域；自行設定的小工具及廣告依原有設定顯示。網站識別預設沿用 WordPress 網站名稱與說明，頁尾固定顯示 Powered by Wumetax。既有已儲存的網站識別、廣告及小工具資料不會被清除。

## 文章外觀與動畫（2.4.2）

控制台下方的 Jimin Paper → 文章外觀與動畫：可設定首頁及其他列表預設排列、訪客切換、續讀、閱讀工具列、H3 目錄及微動畫。續讀沿用 Blog Experience 本機歷史，僅在啟用時顯示。卡片版型偏好及閱讀紀錄只存於裝置；關閉訪客版型選擇後使用網站預設。文章可在 Gutenberg 群組區塊選擇 Paper 提示框。系列記事沿用 `paper_series`，顯示最多 50 篇公開、無密碼的文章。延伸閱讀優先同標籤／分類並排除已顯示的系列文章，最多 3 篇。以內建版 Blog Experience 的延伸閱讀位置設定為準；未啟用擴充時由主題顯示相關文章。

## 廣告

控制台下方的 Jimin Paper → 廣告與版位。預設不投放。先設定 ca-pub- 加 16 位數，指定版位輸入廣告單元數字，或填 banner 並指定 HTTPS 圖片和連結。手動使用 [jp_ad]。文中自動位置取第三個頂層 H2 前，若標題經外掛重寫無法唯一比對就略過。自動廣告在 AdSense 管理，請勿重複安裝廣告碼。管理員與預覽不顯示。啟用虛擬 ads.txt 前檢查既有檔案及其他供應商。

預設等待 window.wutmAdsConsent === true 或 wutm:ads-consent 事件的 detail.granted === true。未收到不載入。撤回後隱藏並在本主題載入廣告腳本時重整。這是接收同意狀態的介面，仍須按適用規範配置同意管理。快取應排除登入與預覽。Google 偏好來源請先核對網站資格。

GPL-2.0-or-later。jf open 粉圓 2.1 授權見 experience/assets/huninn-LICENSE.txt。預覽插畫為 AI 生成。
