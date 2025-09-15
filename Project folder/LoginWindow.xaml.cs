using System;
using System.Collections.Generic;
using System.IO;
using System.Net.Http;
using System.Security.Cryptography;
using System.Text;
using System.Threading.Tasks;
using System.Windows;
using System.Windows.Controls;
using System.Windows.Input;
using Newtonsoft.Json.Linq;

namespace RYLWebshopApp
{
    public static class TokenManager
    {
        private static readonly string tokenFile = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "RYLToken.dat");

        // Simpan token encrypted
        public static void SaveToken(string token)
        {
            byte[] plaintext = Encoding.UTF8.GetBytes(token);
            byte[] encrypted = ProtectedData.Protect(plaintext, null, DataProtectionScope.CurrentUser);
            File.WriteAllBytes(tokenFile, encrypted);
        }

        // Baca token decrypted
        public static string LoadToken()
        {
            if (!File.Exists(tokenFile)) return null;
            byte[] encrypted = File.ReadAllBytes(tokenFile);
            byte[] decrypted = ProtectedData.Unprotect(encrypted, null, DataProtectionScope.CurrentUser);
            return Encoding.UTF8.GetString(decrypted);
        }

        // Hapus token
        public static void ClearToken()
        {
            if (File.Exists(tokenFile)) File.Delete(tokenFile);
        }
    }

    public partial class LoginWindow : Window
    {
        private readonly HttpClient client = new HttpClient();
        private int currentUID = 0;

        public LoginWindow()
        {
            InitializeComponent();
            AutoLoginWithToken();
        }

        private async void AutoLoginWithToken()
        {
            string token = TokenManager.LoadToken();
            if (!string.IsNullOrEmpty(token))
            {
                lblStatus.Text = "Attempting auto-login...";
                await LoginAsync("", "", token); // hantar token ke server
            }
        }

        private async void btnLogin_Click(object sender, RoutedEventArgs e)
        {
            string account = txtAccount.Text.Trim();
            string password = txtPassword.Password.Trim();

            if (string.IsNullOrEmpty(account) || string.IsNullOrEmpty(password))
            {
                lblStatus.Text = "Please enter account and password.";
                return;
            }

            await LoginAsync(account, password);
        }

        // Make window draggable
        private void Window_MouseDown(object sender, MouseButtonEventArgs e)
        {
            if (e.ChangedButton == MouseButton.Left)
                this.DragMove();
        }

        private void btnClose_Click(object sender, RoutedEventArgs e)
        {
            this.Close();
        }

        private void txtAccount_TextChanged(object sender, TextChangedEventArgs e)
        {
            txtAccountWatermark.Visibility = string.IsNullOrEmpty(txtAccount.Text) ? Visibility.Visible : Visibility.Hidden;
        }

        private void txtPassword_PasswordChanged(object sender, RoutedEventArgs e)
        {
            txtPasswordWatermark.Visibility = string.IsNullOrEmpty(txtPassword.Password) ? Visibility.Visible : Visibility.Hidden;
        }

        private async Task LoginAsync(string account, string password, string token = "")
        {
            try
            {
                var values = new Dictionary<string, string>();
                if (!string.IsNullOrEmpty(token))
                    values["token"] = token; // auto-login token
                else
                {
                    values["account"] = account;
                    values["password"] = password;
                }

                var content = new FormUrlEncodedContent(values);
                var response = await client.PostAsync("http://31.58.143.7/testapi/login.php", content);
                var result = await response.Content.ReadAsStringAsync();

                lblStatus.Text = result; // DEBUG

                var j = JObject.Parse(result);

                if ((bool)j["success"])
                {
                    currentUID = (int)j["UID"];
                    int point = (int)j["points"];

                    lblStatus.Text = "Login successful!";

                    // Save token encrypted
                    if (j["token"] != null)
                    {
                        TokenManager.SaveToken(j["token"].ToString());
                    }

                    // Pass UID + chars + point
                    ShopWindow shop = new ShopWindow(currentUID, j["chars"], point);
                    shop.Show();
                    this.Close();
                }
                else
                {
                    lblStatus.Text = j["message"]?.ToString() ?? "Login failed.";
                }
            }
            catch (Exception ex)
            {
                lblStatus.Text = "Error: " + ex.Message;
            }
        }
    }
}
