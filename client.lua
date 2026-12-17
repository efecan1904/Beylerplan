-- Gerekli: LuaSocket + LuaSec. Başka ortamda https.request yerine kendi HTTP fonksiyonunu koy.
local https = require("ssl.https")
local url = require("socket.url")

local Config = {
  ConnectionURL = "https://SITEN.com/wrox/connect.php?id=e3656fc12f558efb4f6e33ad02f2b7b9",
}

local function check(key, hwid)
  local body, code = https.request(Config.ConnectionURL .. "&key=" .. url.escape(key) .. "&hwid=" .. url.escape(hwid))
  if code ~= 200 then return false, "Sunucuya ulaşılamadı" end
  local status, info = body:match("^(%u+)|(.*)$")
  return status == "OK", info or "Geçersiz yanıt"
end

io.write("WROX Key: ")
local ok, info = check(io.read(), "CIHAZ-KIMLIGI") -- cihaza özel bir değer ver
print(ok and ("WROX giriş başarılı, bitiş: " .. info) or ("WROX hata: " .. info))
